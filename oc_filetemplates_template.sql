/*
 Navicat Premium Dump SQL

 Source Server         : online
 Source Server Type    : KingbaseES
 Source Server Version : 120001 (V009R001C002B0014)
 Source Host           : 172.17.199.1:4321
 Source Catalog        : nextcloud_1
 Source Schema         : public

 Target Server Type    : KingbaseES
 Target Server Version : 120001 (V009R001C002B0014)
 File Encoding         : 65001

 Date: 30/01/2026 18:26:50
*/


-- ----------------------------
-- Table structure for oc_filetemplates_template
-- ----------------------------
DROP TABLE IF EXISTS "public"."oc_filetemplates_template";
CREATE TABLE "public"."oc_filetemplates_template" (
  "id" int4 NOT NULL DEFAULT nextval('oc_filetemplates_template_id_seq'::regclass),
  "name" varchar(255) COLLATE "pg_catalog"."default" NOT NULL,
  "category_id" int4,
  "current_version_id" int4,
  "status" int2 DEFAULT 1,
  "created_by" varchar(64) COLLATE "pg_catalog"."default" DEFAULT NULL::character varying,
  "created_at" timestamp(0) DEFAULT NULL::timestamp without time zone
)
;

-- ----------------------------
-- Primary Key structure for table oc_filetemplates_template
-- ----------------------------
ALTER TABLE "public"."oc_filetemplates_template" ADD CONSTRAINT "oc_filetemplates_template_pkey" PRIMARY KEY ("id");
