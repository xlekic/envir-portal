/*
 Navicat Premium Dump SQL

 Source Server         : Postges 17
 Source Server Type    : PostgreSQL
 Source Server Version : 170005 (170005)
 Source Host           : localhost:5432
 Source Catalog        : envir
 Source Schema         : cms

 Target Server Type    : PostgreSQL
 Target Server Version : 170005 (170005)
 File Encoding         : 65001

 Date: 23/09/2025 20:27:49
*/


-- ----------------------------
-- Type structure for content_status_enum
-- ----------------------------
DROP TYPE IF EXISTS "cms"."content_status_enum";
CREATE TYPE "cms"."content_status_enum" AS ENUM (
  'draft',
  'published',
  'archived'
);
ALTER TYPE "cms"."content_status_enum" OWNER TO "postgres";

-- ----------------------------
-- Type structure for user_role_enum
-- ----------------------------
DROP TYPE IF EXISTS "cms"."user_role_enum";
CREATE TYPE "cms"."user_role_enum" AS ENUM (
  'admin',
  'editor',
  'author'
);
ALTER TYPE "cms"."user_role_enum" OWNER TO "postgres";

-- ----------------------------
-- Sequence structure for content_item_translations_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "cms"."content_item_translations_id_seq";
CREATE SEQUENCE "cms"."content_item_translations_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Sequence structure for content_items_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "cms"."content_items_id_seq";
CREATE SEQUENCE "cms"."content_items_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Sequence structure for content_types_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "cms"."content_types_id_seq";
CREATE SEQUENCE "cms"."content_types_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Sequence structure for media_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "cms"."media_id_seq";
CREATE SEQUENCE "cms"."media_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Sequence structure for menu_item_translations_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "cms"."menu_item_translations_id_seq";
CREATE SEQUENCE "cms"."menu_item_translations_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Sequence structure for menu_items_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "cms"."menu_items_id_seq";
CREATE SEQUENCE "cms"."menu_items_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Sequence structure for menus_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "cms"."menus_id_seq";
CREATE SEQUENCE "cms"."menus_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Sequence structure for tags_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "cms"."tags_id_seq";
CREATE SEQUENCE "cms"."tags_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Sequence structure for users_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "cms"."users_id_seq";
CREATE SEQUENCE "cms"."users_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Table structure for content_item_tags
-- ----------------------------
DROP TABLE IF EXISTS "cms"."content_item_tags";
CREATE TABLE "cms"."content_item_tags" (
  "content_item_id" int4 NOT NULL,
  "tag_id" int4 NOT NULL
)
;

-- ----------------------------
-- Table structure for content_item_translations
-- ----------------------------
DROP TABLE IF EXISTS "cms"."content_item_translations";
CREATE TABLE "cms"."content_item_translations" (
  "id" int4 NOT NULL DEFAULT nextval('"cms".content_item_translations_id_seq'::regclass),
  "content_item_id" int4 NOT NULL,
  "language_code" varchar(5) COLLATE "pg_catalog"."default" NOT NULL,
  "title" text COLLATE "pg_catalog"."default" NOT NULL,
  "body" jsonb,
  "excerpt" text COLLATE "pg_catalog"."default",
  "search_vector" tsvector
)
;

-- ----------------------------
-- Table structure for content_items
-- ----------------------------
DROP TABLE IF EXISTS "cms"."content_items";
CREATE TABLE "cms"."content_items" (
  "id" int4 NOT NULL DEFAULT nextval('"cms".content_items_id_seq'::regclass),
  "content_type_id" int4 NOT NULL,
  "author_id" int4 NOT NULL,
  "slug" varchar(255) COLLATE "pg_catalog"."default" NOT NULL,
  "status" "cms"."content_status_enum" NOT NULL DEFAULT 'draft'::cms.content_status_enum,
  "published_at" timestamptz(6),
  "created_at" timestamptz(6) NOT NULL DEFAULT now(),
  "updated_at" timestamptz(6) NOT NULL DEFAULT now()
)
;

-- ----------------------------
-- Table structure for content_types
-- ----------------------------
DROP TABLE IF EXISTS "cms"."content_types";
CREATE TABLE "cms"."content_types" (
  "id" int4 NOT NULL DEFAULT nextval('"cms".content_types_id_seq'::regclass),
  "name" varchar(100) COLLATE "pg_catalog"."default" NOT NULL,
  "slug" varchar(100) COLLATE "pg_catalog"."default" NOT NULL
)
;

-- ----------------------------
-- Table structure for languages
-- ----------------------------
DROP TABLE IF EXISTS "cms"."languages";
CREATE TABLE "cms"."languages" (
  "code" varchar(5) COLLATE "pg_catalog"."default" NOT NULL,
  "name" varchar(50) COLLATE "pg_catalog"."default" NOT NULL,
  "script" varchar(20) COLLATE "pg_catalog"."default" DEFAULT 'latin'::character varying
)
;

-- ----------------------------
-- Table structure for media
-- ----------------------------
DROP TABLE IF EXISTS "cms"."media";
CREATE TABLE "cms"."media" (
  "id" int4 NOT NULL DEFAULT nextval('"cms".media_id_seq'::regclass),
  "uploaded_by_id" int4 NOT NULL,
  "file_name" text COLLATE "pg_catalog"."default" NOT NULL,
  "file_path" text COLLATE "pg_catalog"."default" NOT NULL,
  "mime_type" varchar(100) COLLATE "pg_catalog"."default" NOT NULL,
  "alt_text" text COLLATE "pg_catalog"."default",
  "file_size_kb" int4,
  "created_at" timestamptz(6) NOT NULL DEFAULT now()
)
;

-- ----------------------------
-- Table structure for menu_item_translations
-- ----------------------------
DROP TABLE IF EXISTS "cms"."menu_item_translations";
CREATE TABLE "cms"."menu_item_translations" (
  "id" int4 NOT NULL DEFAULT nextval('"cms".menu_item_translations_id_seq'::regclass),
  "menu_item_id" int4 NOT NULL,
  "language_code" varchar(5) COLLATE "pg_catalog"."default" NOT NULL,
  "title" varchar(255) COLLATE "pg_catalog"."default" NOT NULL
)
;

-- ----------------------------
-- Table structure for menu_items
-- ----------------------------
DROP TABLE IF EXISTS "cms"."menu_items";
CREATE TABLE "cms"."menu_items" (
  "id" int4 NOT NULL DEFAULT nextval('"cms".menu_items_id_seq'::regclass),
  "menu_id" int4 NOT NULL,
  "parent_id" int4,
  "url" text COLLATE "pg_catalog"."default" NOT NULL,
  "item_order" int4 NOT NULL DEFAULT 0,
  "target_content_id" int4
)
;

-- ----------------------------
-- Table structure for menus
-- ----------------------------
DROP TABLE IF EXISTS "cms"."menus";
CREATE TABLE "cms"."menus" (
  "id" int4 NOT NULL DEFAULT nextval('"cms".menus_id_seq'::regclass),
  "name" varchar(100) COLLATE "pg_catalog"."default" NOT NULL,
  "slug" varchar(100) COLLATE "pg_catalog"."default" NOT NULL
)
;

-- ----------------------------
-- Table structure for tags
-- ----------------------------
DROP TABLE IF EXISTS "cms"."tags";
CREATE TABLE "cms"."tags" (
  "id" int4 NOT NULL DEFAULT nextval('"cms".tags_id_seq'::regclass),
  "name" varchar(100) COLLATE "pg_catalog"."default" NOT NULL,
  "slug" varchar(100) COLLATE "pg_catalog"."default" NOT NULL
)
;

-- ----------------------------
-- Table structure for users
-- ----------------------------
DROP TABLE IF EXISTS "cms"."users";
CREATE TABLE "cms"."users" (
  "id" int4 NOT NULL DEFAULT nextval('"cms".users_id_seq'::regclass),
  "username" varchar(100) COLLATE "pg_catalog"."default" NOT NULL,
  "full_name" varchar(255) COLLATE "pg_catalog"."default",
  "email" varchar(255) COLLATE "pg_catalog"."default" NOT NULL,
  "password_hash" varchar(255) COLLATE "pg_catalog"."default" NOT NULL,
  "role" "cms"."user_role_enum" NOT NULL DEFAULT 'author'::cms.user_role_enum,
  "created_at" timestamptz(6) NOT NULL DEFAULT now()
)
;

-- ----------------------------
-- Function structure for update_content_search_vector
-- ----------------------------
DROP FUNCTION IF EXISTS "cms"."update_content_search_vector"();
CREATE OR REPLACE FUNCTION "cms"."update_content_search_vector"()
  RETURNS "pg_catalog"."trigger" AS $BODY$
BEGIN
    -- Combine title and excerpt into the search vector
    NEW.search_vector :=
        setweight(to_tsvector('english', coalesce(NEW.title, '')), 'A') ||
        setweight(to_tsvector('english', coalesce(NEW.excerpt, '')), 'B');
    RETURN NEW;
END;
$BODY$
  LANGUAGE plpgsql VOLATILE
  COST 100;

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "cms"."content_item_translations_id_seq"
OWNED BY "cms"."content_item_translations"."id";
SELECT setval('"cms"."content_item_translations_id_seq"', 212, true);

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "cms"."content_items_id_seq"
OWNED BY "cms"."content_items"."id";
SELECT setval('"cms"."content_items_id_seq"', 4, true);

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "cms"."content_types_id_seq"
OWNED BY "cms"."content_types"."id";
SELECT setval('"cms"."content_types_id_seq"', 4, true);

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "cms"."media_id_seq"
OWNED BY "cms"."media"."id";
SELECT setval('"cms"."media_id_seq"', 10, true);

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "cms"."menu_item_translations_id_seq"
OWNED BY "cms"."menu_item_translations"."id";
SELECT setval('"cms"."menu_item_translations_id_seq"', 69, true);

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "cms"."menu_items_id_seq"
OWNED BY "cms"."menu_items"."id";
SELECT setval('"cms"."menu_items_id_seq"', 27, true);

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "cms"."menus_id_seq"
OWNED BY "cms"."menus"."id";
SELECT setval('"cms"."menus_id_seq"', 2, true);

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "cms"."tags_id_seq"
OWNED BY "cms"."tags"."id";
SELECT setval('"cms"."tags_id_seq"', 1, false);

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "cms"."users_id_seq"
OWNED BY "cms"."users"."id";
SELECT setval('"cms"."users_id_seq"', 1, true);

-- ----------------------------
-- Primary Key structure for table content_item_tags
-- ----------------------------
ALTER TABLE "cms"."content_item_tags" ADD CONSTRAINT "content_item_tags_pkey" PRIMARY KEY ("content_item_id", "tag_id");

-- ----------------------------
-- Triggers structure for table content_item_translations
-- ----------------------------
CREATE TRIGGER "tsvector_update" BEFORE INSERT OR UPDATE ON "cms"."content_item_translations"
FOR EACH ROW
EXECUTE PROCEDURE "cms"."update_content_search_vector"();

-- ----------------------------
-- Uniques structure for table content_item_translations
-- ----------------------------
ALTER TABLE "cms"."content_item_translations" ADD CONSTRAINT "content_item_translations_content_item_id_language_code_key" UNIQUE ("content_item_id", "language_code");

-- ----------------------------
-- Primary Key structure for table content_item_translations
-- ----------------------------
ALTER TABLE "cms"."content_item_translations" ADD CONSTRAINT "content_item_translations_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Indexes structure for table content_items
-- ----------------------------
CREATE INDEX "idx_content_items_slug" ON "cms"."content_items" USING btree (
  "slug" COLLATE "pg_catalog"."default" "pg_catalog"."text_ops" ASC NULLS LAST
);
CREATE INDEX "idx_content_items_status" ON "cms"."content_items" USING btree (
  "status" "pg_catalog"."enum_ops" ASC NULLS LAST
);

-- ----------------------------
-- Uniques structure for table content_items
-- ----------------------------
ALTER TABLE "cms"."content_items" ADD CONSTRAINT "content_items_slug_key" UNIQUE ("slug");

-- ----------------------------
-- Primary Key structure for table content_items
-- ----------------------------
ALTER TABLE "cms"."content_items" ADD CONSTRAINT "content_items_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Uniques structure for table content_types
-- ----------------------------
ALTER TABLE "cms"."content_types" ADD CONSTRAINT "content_types_name_key" UNIQUE ("name");
ALTER TABLE "cms"."content_types" ADD CONSTRAINT "content_types_slug_key" UNIQUE ("slug");

-- ----------------------------
-- Primary Key structure for table content_types
-- ----------------------------
ALTER TABLE "cms"."content_types" ADD CONSTRAINT "content_types_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Primary Key structure for table languages
-- ----------------------------
ALTER TABLE "cms"."languages" ADD CONSTRAINT "languages_pkey" PRIMARY KEY ("code");

-- ----------------------------
-- Uniques structure for table media
-- ----------------------------
ALTER TABLE "cms"."media" ADD CONSTRAINT "media_file_path_key" UNIQUE ("file_path");

-- ----------------------------
-- Primary Key structure for table media
-- ----------------------------
ALTER TABLE "cms"."media" ADD CONSTRAINT "media_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Uniques structure for table menu_item_translations
-- ----------------------------
ALTER TABLE "cms"."menu_item_translations" ADD CONSTRAINT "menu_item_translations_menu_item_id_language_code_key" UNIQUE ("menu_item_id", "language_code");

-- ----------------------------
-- Primary Key structure for table menu_item_translations
-- ----------------------------
ALTER TABLE "cms"."menu_item_translations" ADD CONSTRAINT "menu_item_translations_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Indexes structure for table menu_items
-- ----------------------------
CREATE INDEX "idx_menu_items_menu_id" ON "cms"."menu_items" USING btree (
  "menu_id" "pg_catalog"."int4_ops" ASC NULLS LAST
);

-- ----------------------------
-- Primary Key structure for table menu_items
-- ----------------------------
ALTER TABLE "cms"."menu_items" ADD CONSTRAINT "menu_items_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Uniques structure for table menus
-- ----------------------------
ALTER TABLE "cms"."menus" ADD CONSTRAINT "menus_name_key" UNIQUE ("name");
ALTER TABLE "cms"."menus" ADD CONSTRAINT "menus_slug_key" UNIQUE ("slug");

-- ----------------------------
-- Primary Key structure for table menus
-- ----------------------------
ALTER TABLE "cms"."menus" ADD CONSTRAINT "menus_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Indexes structure for table tags
-- ----------------------------
CREATE INDEX "idx_tags_slug" ON "cms"."tags" USING btree (
  "slug" COLLATE "pg_catalog"."default" "pg_catalog"."text_ops" ASC NULLS LAST
);

-- ----------------------------
-- Uniques structure for table tags
-- ----------------------------
ALTER TABLE "cms"."tags" ADD CONSTRAINT "tags_name_key" UNIQUE ("name");
ALTER TABLE "cms"."tags" ADD CONSTRAINT "tags_slug_key" UNIQUE ("slug");

-- ----------------------------
-- Primary Key structure for table tags
-- ----------------------------
ALTER TABLE "cms"."tags" ADD CONSTRAINT "tags_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Uniques structure for table users
-- ----------------------------
ALTER TABLE "cms"."users" ADD CONSTRAINT "users_username_key" UNIQUE ("username");
ALTER TABLE "cms"."users" ADD CONSTRAINT "users_email_key" UNIQUE ("email");

-- ----------------------------
-- Primary Key structure for table users
-- ----------------------------
ALTER TABLE "cms"."users" ADD CONSTRAINT "users_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Foreign Keys structure for table content_item_tags
-- ----------------------------
ALTER TABLE "cms"."content_item_tags" ADD CONSTRAINT "content_item_tags_content_item_id_fkey" FOREIGN KEY ("content_item_id") REFERENCES "cms"."content_items" ("id") ON DELETE CASCADE ON UPDATE NO ACTION;
ALTER TABLE "cms"."content_item_tags" ADD CONSTRAINT "content_item_tags_tag_id_fkey" FOREIGN KEY ("tag_id") REFERENCES "cms"."tags" ("id") ON DELETE CASCADE ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table content_item_translations
-- ----------------------------
ALTER TABLE "cms"."content_item_translations" ADD CONSTRAINT "content_item_translations_content_item_id_fkey" FOREIGN KEY ("content_item_id") REFERENCES "cms"."content_items" ("id") ON DELETE CASCADE ON UPDATE NO ACTION;
ALTER TABLE "cms"."content_item_translations" ADD CONSTRAINT "content_item_translations_language_code_fkey" FOREIGN KEY ("language_code") REFERENCES "cms"."languages" ("code") ON DELETE CASCADE ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table content_items
-- ----------------------------
ALTER TABLE "cms"."content_items" ADD CONSTRAINT "content_items_author_id_fkey" FOREIGN KEY ("author_id") REFERENCES "cms"."users" ("id") ON DELETE NO ACTION ON UPDATE NO ACTION;
ALTER TABLE "cms"."content_items" ADD CONSTRAINT "content_items_content_type_id_fkey" FOREIGN KEY ("content_type_id") REFERENCES "cms"."content_types" ("id") ON DELETE NO ACTION ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table media
-- ----------------------------
ALTER TABLE "cms"."media" ADD CONSTRAINT "media_uploaded_by_id_fkey" FOREIGN KEY ("uploaded_by_id") REFERENCES "cms"."users" ("id") ON DELETE NO ACTION ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table menu_item_translations
-- ----------------------------
ALTER TABLE "cms"."menu_item_translations" ADD CONSTRAINT "menu_item_translations_language_code_fkey" FOREIGN KEY ("language_code") REFERENCES "cms"."languages" ("code") ON DELETE CASCADE ON UPDATE NO ACTION;
ALTER TABLE "cms"."menu_item_translations" ADD CONSTRAINT "menu_item_translations_menu_item_id_fkey" FOREIGN KEY ("menu_item_id") REFERENCES "cms"."menu_items" ("id") ON DELETE CASCADE ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table menu_items
-- ----------------------------
ALTER TABLE "cms"."menu_items" ADD CONSTRAINT "menu_items_menu_id_fkey" FOREIGN KEY ("menu_id") REFERENCES "cms"."menus" ("id") ON DELETE CASCADE ON UPDATE NO ACTION;
ALTER TABLE "cms"."menu_items" ADD CONSTRAINT "menu_items_parent_id_fkey" FOREIGN KEY ("parent_id") REFERENCES "cms"."menu_items" ("id") ON DELETE CASCADE ON UPDATE NO ACTION;
ALTER TABLE "cms"."menu_items" ADD CONSTRAINT "menu_items_target_content_id_fkey" FOREIGN KEY ("target_content_id") REFERENCES "cms"."content_items" ("id") ON DELETE SET NULL ON UPDATE NO ACTION;
