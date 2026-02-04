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

 Date: 04/02/2026 15:25:05
*/


-- ----------------------------
-- Table structure for oc_group_user
-- ----------------------------
DROP TABLE IF EXISTS "public"."oc_group_user";
CREATE TABLE "public"."oc_group_user" (
  "gid" varchar(64) COLLATE "pg_catalog"."default" NOT NULL DEFAULT ''::character varying,
  "uid" varchar(64) COLLATE "pg_catalog"."default" NOT NULL DEFAULT ''::character varying
)
;

-- ----------------------------
-- Indexes structure for table oc_group_user
-- ----------------------------
CREATE INDEX "gu_uid_index" ON "public"."oc_group_user" USING btree (
  "uid" COLLATE "pg_catalog"."default" "pg_catalog"."text_ops" ASC NULLS LAST
);

-- ----------------------------
-- Primary Key structure for table oc_group_user
-- ----------------------------
ALTER TABLE "public"."oc_group_user" ADD CONSTRAINT "oc_group_user_pkey" PRIMARY KEY ("gid", "uid");
