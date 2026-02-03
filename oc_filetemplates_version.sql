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

 Date: 30/01/2026 18:27:05
*/


-- ----------------------------
-- Table structure for oc_filetemplates_version
-- ----------------------------
DROP TABLE IF EXISTS "public"."oc_filetemplates_version";
CREATE TABLE "public"."oc_filetemplates_version" (
  "id" int4 NOT NULL DEFAULT nextval('oc_filetemplates_version_id_seq'::regclass),
  "template_id" int4 NOT NULL,
  "file_id" int8 NOT NULL,
  "version_code" varchar(32) COLLATE "pg_catalog"."default" DEFAULT NULL::character varying,
  "file_name" varchar(255) COLLATE "pg_catalog"."default" DEFAULT NULL::character varying,
  "file_ext" varchar(16) COLLATE "pg_catalog"."default" DEFAULT NULL::character varying,
  "status" int2 DEFAULT 1,
  "created_by" varchar(64) COLLATE "pg_catalog"."default" DEFAULT NULL::character varying,
  "created_at" timestamp(0) DEFAULT NULL::timestamp without time zone
)
;

-- ----------------------------
-- Primary Key structure for table oc_filetemplates_version
-- ----------------------------
ALTER TABLE "public"."oc_filetemplates_version" ADD CONSTRAINT "oc_filetemplates_version_pkey" PRIMARY KEY ("id");
