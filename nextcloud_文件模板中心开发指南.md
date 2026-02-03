# Nextcloud 文件模板中心（File Template Center）

> 面向 **Cursor + Nextcloud App Framework** 的实战开发文档

---

## 1. 项目目标

构建一个 Nextcloud 应用 **文件模板中心（File Template Center）**，用于集中管理和使用模板文件：

- 支持模板格式：`.docx / .doc / .pdf / .wps`
- 模板统一存储在 Nextcloud Files 中
- 数据库存储模板元数据（名称、分类、版本、权限等）
- 前端 Vue 管理与使用模板
- 后端 PHP（AppFramework）提供 REST API

本阶段目标：

> **模板数据从数据库读取 → API 返回 → Vue 页面展示（跑起来）**

---

## 2. 技术选型

| 层级 | 技术 |
|---|---|
| 后端 | Nextcloud AppFramework (PHP 8+) |
| 数据库 | Nextcloud 内置 DB（MySQL / PostgreSQL / SQLite）|
| ORM | QBMapper |
| 文件系统 | IRootFolder / Node API |
| 前端 | Vue 3 + @nextcloud/vue |
| 构建 | Vite |
| IDE | Cursor |

---

## 3. 应用目录结构（推荐）

```text
filetemplate/
├── appinfo/
│   ├── info.xml
│   ├── routes.php
│   └── application.php
├── lib/
│   ├── Controller/
│   │   └── TemplateController.php
│   ├── Db/
│   │   ├── Template.php
│   │   ├── TemplateMapper.php
│   │   ├── TemplateVersion.php
│   │   └── TemplateVersionMapper.php
│   └── Service/
│       └── TemplateService.php
├── src/
│   ├── main.js
│   ├── api/
│   │   └── template.js
│   ├── views/
│   │   └── TemplateCenter.vue
│   └── App.vue
├── templates/
│   └── main.php
└── package.json
```

---

## 4. 数据模型设计（最小可运行）

### 4.1 模板表 `oc_template`

```sql
CREATE TABLE oc_template (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  category_id INT DEFAULT NULL,
  current_version_id INT DEFAULT NULL,
  status TINYINT DEFAULT 1,
  created_by VARCHAR(64),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### 4.2 模板版本表 `oc_template_version`

```sql
CREATE TABLE oc_template_version (
  id INT AUTO_INCREMENT PRIMARY KEY,
  template_id INT NOT NULL,
  file_id BIGINT NOT NULL,
  version_code VARCHAR(32),
  file_name VARCHAR(255),
  file_ext VARCHAR(16),
  status TINYINT DEFAULT 1,
  created_by VARCHAR(64),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

---

## 5. 后端实现（从数据库开始）

### 5.1 Entity：Template

```php
class Template extends Entity {
    protected $name;
    protected $categoryId;
    protected $currentVersionId;
    protected $status;
}
```

---

### 5.2 Mapper：TemplateMapper

```php
class TemplateMapper extends QBMapper {
    public function __construct(IDBConnection $db) {
        parent::__construct($db, 'template', Template::class);
    }

    public function findAllEnabled(): array {
        $qb = $this->db->getQueryBuilder();
        $qb->select('*')
           ->from($this->tableName)
           ->where(
               $qb->expr()->eq('status', $qb->createNamedParameter(1))
           );
        return $this->findEntities($qb);
    }
}
```

---

### 5.3 Mapper：TemplateVersionMapper

```php
class TemplateVersionMapper extends QBMapper {
    public function __construct(IDBConnection $db) {
        parent::__construct($db, 'template_version', TemplateVersion::class);
    }

    public function findCurrentByTemplate(int $templateId): ?TemplateVersion {
        $qb = $this->db->getQueryBuilder();
        $qb->select('*')
           ->from($this->tableName)
           ->where(
               $qb->expr()->eq('template_id', $qb->createNamedParameter($templateId))
           )
           ->andWhere(
               $qb->expr()->eq('status', $qb->createNamedParameter(1))
           );
        return $this->findEntity($qb);
    }
}
```

---

### 5.4 Service：TemplateService

```php
class TemplateService {
    public function __construct(
        private TemplateMapper $templateMapper,
        private TemplateVersionMapper $versionMapper
    ) {}

    public function listTemplates(): array {
        $templates = $this->templateMapper->findAllEnabled();
        $result = [];

        foreach ($templates as $tpl) {
            $version = $this->versionMapper->findCurrentByTemplate($tpl->getId());
            if (!$version) continue;

            $result[] = [
                'id' => $tpl->getId(),
                'name' => $tpl->getName(),
                'fileExt' => $version->getFileExt(),
                'versionCode' => $version->getVersionCode(),
            ];
        }

        return $result;
    }
}
```

---

### 5.5 Controller：TemplateController

```php
class TemplateController extends Controller {

    public function __construct(
        string $appName,
        IRequest $request,
        private TemplateService $templateService
    ) {
        parent::__construct($appName, $request);
    }

    /**
     * @NoAdminRequired
     */
    public function index(): DataResponse {
        return new DataResponse(
            $this->templateService->listTemplates()
        );
    }
}
```

---

## 6. 路由定义

```php
return [
  'routes' => [
    ['name' => 'template#index', 'url' => '/api/templates', 'verb' => 'GET'],
  ]
];
```

---

## 7. 前端 Vue 接口

### 7.1 API 封装

```js
import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'

export function fetchTemplates() {
  return axios.get(generateUrl('/apps/filetemplate/api/templates'))
}
```

---

### 7.2 TemplateCenter.vue（最小可跑）

```vue
<template>
  <ul>
    <li v-for="t in templates" :key="t.id">
      {{ t.name }} ({{ t.fileExt }} / {{ t.versionCode }})
    </li>
  </ul>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { fetchTemplates } from '../api/template'

const templates = ref([])

onMounted(async () => {
  const res = await fetchTemplates()
  templates.value = res.data
})
</script>
```

---

## 8. 初始化测试数据

```sql
INSERT INTO oc_template (id, name, status) VALUES (1, '人事劳动合同', 1);

INSERT INTO oc_template_version
(template_id, file_id, version_code, file_name, file_ext, status)
VALUES (1, 1001, 'v1.0', 'hr_contract.docx', 'DOCX', 1);
```

> ⚠️ `file_id` 必须来自 `oc_filecache`

---

## 9. 启动与验证

1. 启用应用：

```bash
occ app:enable filetemplate
```

2. 打开页面：

```text
/index.php/apps/filetemplate
```

3. Vue 页面成功显示模板列表 → 数据链路打通 🎉

---

## 10. 下一步（推荐顺序）

1. 模板 → 新建文件（复制 File Node）
2. 模板分类树（左侧导航）
3. 权限模型（部门 / 角色）
4. OnlyOffice / WPS 打开模板
5. 模板版本管理

---

> 如果你愿意，我可以继续为你补：
> - Cursor Prompt（一步步生成代码）
> - 文件复制完整实现
> - 权限模型设计
> - 生产级模板中心架构



---

## 11. 模板 → 新建文件（核心能力实现）

> 目标：用户点击【使用模板】后，在自己目录中生成一份新文件

---

### 11.1 设计原则

- **模板文件只读**（存放在统一模板目录）
- **生成文件归用户所有**
- 使用 Nextcloud 原生 Files API（不直接操作磁盘）

---

### 11.2 API 设计

```text
POST /apps/filetemplate/api/templates/{id}/create
```

请求体：

```json
{
  "targetDir": "/Documents",
  "filename": "劳动合同.docx"
}
```

返回：

```json
{
  "fileId": 2345,
  "path": "/Documents/劳动合同.docx"
}
```

---

### 11.3 Service：createFromTemplate

```php
use OCP\Files\NotFoundException;

public function createFromTemplate(
    int $templateId,
    string $targetDir,
    string $filename
): array {
    $user = $this->userSession->getUser();
    $userFolder = $this->rootFolder->getUserFolder($user->getUID());

    // 1. 获取模板版本
    $version = $this->versionMapper->findCurrentByTemplate($templateId);
    if (!$version) {
        throw new \Exception('Template version not found');
    }

    // 2. 获取模板文件 Node（通过 file_id）
    $nodes = $this->rootFolder->getById($version->getFileId());
    $templateNode = $nodes[0] ?? null;

    if (!$templateNode) {
        throw new NotFoundException('Template file not found');
    }

    // 3. 目标目录
    $destDir = $userFolder->get($targetDir);

    // 4. 复制文件
    $newFile = $templateNode->copy(
        $destDir->getPath() . '/' . $filename
    );

    return [
        'fileId' => $newFile->getId(),
        'path'   => $newFile->getPath(),
    ];
}
```

---

### 11.4 Controller

```php
/**
 * @NoAdminRequired
 */
public function create(int $id): DataResponse {
    $params = $this->request->getParams();

    return new DataResponse(
        $this->templateService->createFromTemplate(
            $id,
            $params['targetDir'],
            $params['filename']
        )
    );
}
```

---

### 11.5 路由

```php
[
  'name' => 'template#create',
  'url'  => '/api/templates/{id}/create',
  'verb' => 'POST',
],
```

---

### 11.6 前端调用（Vue）

```js
export function createFromTemplate(id, payload) {
  return axios.post(
    generateUrl(`/apps/filetemplate/api/templates/${id}/create`),
    payload
  )
}
```

```js
await createFromTemplate(template.id, {
  targetDir: '/Documents',
  filename: `${template.name}.${template.fileExt.toLowerCase()}`,
})
```

---

### 11.7 常见坑位（Cursor 重点提示）

- ❌ 不要直接拼磁盘路径
- ✅ 始终使用 Node API（copy / move）
- ❌ file_id 不存在会直接 404
- ✅ 先在 Files 中上传模板文件，再绑定 file_id

---

### 11.8 Cursor Prompt（强烈推荐）

在 Cursor 中选中 `createFromTemplate` 方法，输入：

```
为当前 createFromTemplate 方法补充：
1. 文件名冲突自动重命名（xxx (1).docx）
2. 捕获 Files 异常并转换为 AppFramework 异常
3. 返回 mimeType 与 size
```

---

## 12. 用户操作：上传后的自动缓存

当用户在页面点击【模板上传】并上传成功后，系统会自动将模板文件内容与关键元数据写入 AppData（无需再手动点击【使用模板】触发缓存）。

### 12.1 自动缓存包含哪些信息

- 文件内容（用于后续快速读取/校验）
- 文件名与扩展名（例如 `合同模板.docx` / `DOCX`）
- 上传时间戳、上传用户
- templateId / versionId / fileId / parentId 等关联信息

### 12.2 缓存失败时的行为（降级策略）

- 上传成功优先：即使缓存写入失败，模板仍会正常保存到文件系统与数据库
- 页面提示：上传返回中会带上 `cached` / `cacheError` 字段，前端会提示“上传成功（缓存失败，已自动降级）”

### 12.3 注意事项

- AppData 属于服务器侧存储，清理/迁移会影响缓存命中，但不影响已上传的模板文件本体
- 若出现“上传成功但列表未刷新”，可手动刷新页面后再查看
