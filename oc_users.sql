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

 Date: 04/02/2026 15:22:26
*/


-- ----------------------------
-- Table structure for oc_users
-- ----------------------------
DROP TABLE IF EXISTS "public"."oc_users";
CREATE TABLE "public"."oc_users" (
  "uid" varchar(64) COLLATE "pg_catalog"."default" NOT NULL DEFAULT ''::character varying,
  "displayname" varchar(64) COLLATE "pg_catalog"."default" DEFAULT NULL::character varying,
  "password" varchar(255) COLLATE "pg_catalog"."default" NOT NULL DEFAULT ''::character varying,
  "uid_lower" varchar(64) COLLATE "pg_catalog"."default" DEFAULT ''::character varying
)
;

-- ----------------------------
-- Indexes structure for table oc_users
-- ----------------------------
CREATE INDEX "user_uid_lower" ON "public"."oc_users" USING btree (
  "uid_lower" COLLATE "pg_catalog"."default" "pg_catalog"."text_ops" ASC NULLS LAST
);

-- ----------------------------
-- Primary Key structure for table oc_users
-- ----------------------------
ALTER TABLE "public"."oc_users" ADD CONSTRAINT "oc_users_pkey" PRIMARY KEY ("uid");
