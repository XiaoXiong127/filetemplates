## 开发环境搭建 (Development Setup)

从 Git 拉取项目后，请执行以下命令来初始化环境：

### 1. 后端依赖 (Backend)
执行以下命令安装 PHP 依赖（`vendor`）及开发工具（`vendor-bin`）：

```bash
composer install
```

### 2. 前端构建 (Frontend)
执行以下命令安装前端依赖并构建资源文件（`js/`, `css/`）：

```bash
npm install
npm run build
```
