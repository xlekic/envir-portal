/*
 Navicat Premium Dump SQL

 Source Server         : Postges 17
 Source Server Type    : PostgreSQL
 Source Server Version : 170005 (170005)
 Source Host           : localhost:5432
 Source Catalog        : envir
 Source Schema         : reporting

 Target Server Type    : PostgreSQL
 Target Server Version : 170005 (170005)
 File Encoding         : 65001

 Date: 23/09/2025 20:27:08
*/


-- ----------------------------
-- Type structure for obligation_priority_enum
-- ----------------------------
DROP TYPE IF EXISTS "reporting"."obligation_priority_enum";
CREATE TYPE "reporting"."obligation_priority_enum" AS ENUM (
  'Low',
  'Medium',
  'High'
);
ALTER TYPE "reporting"."obligation_priority_enum" OWNER TO "postgres";

-- ----------------------------
-- Type structure for obligation_status_enum
-- ----------------------------
DROP TYPE IF EXISTS "reporting"."obligation_status_enum";
CREATE TYPE "reporting"."obligation_status_enum" AS ENUM (
  'Pending',
  'Active',
  'Obsolete'
);
ALTER TYPE "reporting"."obligation_status_enum" OWNER TO "postgres";

-- ----------------------------
-- Type structure for stakeholder_level_enum
-- ----------------------------
DROP TYPE IF EXISTS "reporting"."stakeholder_level_enum";
CREATE TYPE "reporting"."stakeholder_level_enum" AS ENUM (
  'EU',
  'State',
  'FBiH',
  'RS',
  'BD'
);
ALTER TYPE "reporting"."stakeholder_level_enum" OWNER TO "postgres";

-- ----------------------------
-- Sequence structure for data_flow_type_translations_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "reporting"."data_flow_type_translations_id_seq";
CREATE SEQUENCE "reporting"."data_flow_type_translations_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Sequence structure for data_flow_types_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "reporting"."data_flow_types_id_seq";
CREATE SEQUENCE "reporting"."data_flow_types_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Sequence structure for eionet_dataflows_timeline_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "reporting"."eionet_dataflows_timeline_id_seq";
CREATE SEQUENCE "reporting"."eionet_dataflows_timeline_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Sequence structure for eionet_groups_id_group_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "reporting"."eionet_groups_id_group_seq";
CREATE SEQUENCE "reporting"."eionet_groups_id_group_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Sequence structure for eionet_groups_translations_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "reporting"."eionet_groups_translations_id_seq";
CREATE SEQUENCE "reporting"."eionet_groups_translations_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Sequence structure for eurostat_dataflows_timeline_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "reporting"."eurostat_dataflows_timeline_id_seq";
CREATE SEQUENCE "reporting"."eurostat_dataflows_timeline_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Sequence structure for files_content_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "reporting"."files_content_id_seq";
CREATE SEQUENCE "reporting"."files_content_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Sequence structure for files_details_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "reporting"."files_details_id_seq";
CREATE SEQUENCE "reporting"."files_details_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Sequence structure for files_obligations_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "reporting"."files_obligations_id_seq";
CREATE SEQUENCE "reporting"."files_obligations_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Sequence structure for files_web_links_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "reporting"."files_web_links_id_seq";
CREATE SEQUENCE "reporting"."files_web_links_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Sequence structure for frequencies_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "reporting"."frequencies_id_seq";
CREATE SEQUENCE "reporting"."frequencies_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Sequence structure for frequency_translations_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "reporting"."frequency_translations_id_seq";
CREATE SEQUENCE "reporting"."frequency_translations_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Sequence structure for obligation_translations_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "reporting"."obligation_translations_id_seq";
CREATE SEQUENCE "reporting"."obligation_translations_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Sequence structure for obligation_visualizations_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "reporting"."obligation_visualizations_id_seq";
CREATE SEQUENCE "reporting"."obligation_visualizations_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Sequence structure for reporting_bodies_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "reporting"."reporting_bodies_id_seq";
CREATE SEQUENCE "reporting"."reporting_bodies_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Sequence structure for reporting_body_translations_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "reporting"."reporting_body_translations_id_seq";
CREATE SEQUENCE "reporting"."reporting_body_translations_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Sequence structure for stakeholder_translations_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "reporting"."stakeholder_translations_id_seq";
CREATE SEQUENCE "reporting"."stakeholder_translations_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Sequence structure for topic_translations_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "reporting"."topic_translations_id_seq";
CREATE SEQUENCE "reporting"."topic_translations_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Sequence structure for topics_id_seq
-- ----------------------------
DROP SEQUENCE IF EXISTS "reporting"."topics_id_seq";
CREATE SEQUENCE "reporting"."topics_id_seq" 
INCREMENT 1
MINVALUE  1
MAXVALUE 2147483647
START 1
CACHE 1;

-- ----------------------------
-- Table structure for convention_dataflows
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."convention_dataflows";
CREATE TABLE "reporting"."convention_dataflows" (
  "id" int4 NOT NULL,
  "obligation_id" int4 NOT NULL,
  "full_name" text COLLATE "pg_catalog"."default",
  "responsible_body" varchar(255) COLLATE "pg_catalog"."default",
  "link_to_convention" text COLLATE "pg_catalog"."default",
  "type_of_report" varchar(255) COLLATE "pg_catalog"."default",
  "ratification_status" bool,
  "ratification_date" date,
  "ratification_document" varchar(255) COLLATE "pg_catalog"."default",
  "ratification_document_link" text COLLATE "pg_catalog"."default",
  "comment" text COLLATE "pg_catalog"."default",
  "id_rod" int4
)
;

-- ----------------------------
-- Table structure for convention_dataflows_timeline
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."convention_dataflows_timeline";
CREATE TABLE "reporting"."convention_dataflows_timeline" (
  "id" int4 NOT NULL,
  "obligation_id" int4 NOT NULL,
  "delivery_date" date,
  "period_scope" varchar(50) COLLATE "pg_catalog"."default",
  "document_official_title" text COLLATE "pg_catalog"."default",
  "document_title" text COLLATE "pg_catalog"."default",
  "link_to_delivery" text COLLATE "pg_catalog"."default",
  "delivered_by" varchar(255) COLLATE "pg_catalog"."default",
  "delivery_scope" varchar(100) COLLATE "pg_catalog"."default",
  "comment" text COLLATE "pg_catalog"."default",
  "local_path" text COLLATE "pg_catalog"."default"
)
;

-- ----------------------------
-- Table structure for data_flow_type_translations
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."data_flow_type_translations";
CREATE TABLE "reporting"."data_flow_type_translations" (
  "id" int4 NOT NULL DEFAULT nextval('"reporting".data_flow_type_translations_id_seq'::regclass),
  "data_flow_type_id" int4 NOT NULL,
  "language_code" varchar(5) COLLATE "pg_catalog"."default" NOT NULL,
  "name" varchar(255) COLLATE "pg_catalog"."default" NOT NULL
)
;

-- ----------------------------
-- Table structure for data_flow_types
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."data_flow_types";
CREATE TABLE "reporting"."data_flow_types" (
  "id" int4 NOT NULL DEFAULT nextval('"reporting".data_flow_types_id_seq'::regclass),
  "slug" varchar(255) COLLATE "pg_catalog"."default" NOT NULL
)
;

-- ----------------------------
-- Table structure for eionet_dataflows
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."eionet_dataflows";
CREATE TABLE "reporting"."eionet_dataflows" (
  "id" int4 NOT NULL,
  "obligation_id" int4 NOT NULL,
  "obligation_type" varchar(100) COLLATE "pg_catalog"."default",
  "reporting_platform" varchar(100) COLLATE "pg_catalog"."default",
  "eu_link_to_dataflow" text COLLATE "pg_catalog"."default",
  "id_rod" int4,
  "eu_legal_instrument" text COLLATE "pg_catalog"."default",
  "eu_link_to_legal_instrument" text COLLATE "pg_catalog"."default",
  "eu_link_to_reporting_guidelines" text COLLATE "pg_catalog"."default"
)
;

-- ----------------------------
-- Table structure for eionet_dataflows_timeline
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."eionet_dataflows_timeline";
CREATE TABLE "reporting"."eionet_dataflows_timeline" (
  "id" int4 NOT NULL DEFAULT nextval('"reporting".eionet_dataflows_timeline_id_seq'::regclass),
  "obligation_id" int4 NOT NULL,
  "delivery_date" date,
  "period_scope" varchar(50) COLLATE "pg_catalog"."default",
  "delivery_cicle" varchar(50) COLLATE "pg_catalog"."default",
  "link_to_delivery" text COLLATE "pg_catalog"."default",
  "eionet_score_old" varchar(50) COLLATE "pg_catalog"."default",
  "eionet_score_new" varchar(50) COLLATE "pg_catalog"."default",
  "delivered_by" varchar(100) COLLATE "pg_catalog"."default",
  "delivery_scope" varchar(100) COLLATE "pg_catalog"."default",
  "comment" text COLLATE "pg_catalog"."default",
  "local_path" text COLLATE "pg_catalog"."default",
  "map_representation" jsonb,
  "chart_representation" jsonb,
  "table_representation" jsonb
)
;

-- ----------------------------
-- Table structure for eionet_groups
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."eionet_groups";
CREATE TABLE "reporting"."eionet_groups" (
  "id_group" int4 NOT NULL DEFAULT nextval('"reporting".eionet_groups_id_group_seq'::regclass),
  "slug" text COLLATE "pg_catalog"."default" NOT NULL,
  "group_type" varchar(50) COLLATE "pg_catalog"."default",
  "reportnet2_acronym" varchar(255) COLLATE "pg_catalog"."default",
  "reportnet3_acronym" varchar(255) COLLATE "pg_catalog"."default"
)
;

-- ----------------------------
-- Table structure for eionet_groups_translations
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."eionet_groups_translations";
CREATE TABLE "reporting"."eionet_groups_translations" (
  "id" int4 NOT NULL DEFAULT nextval('"reporting".eionet_groups_translations_id_seq'::regclass),
  "eionet_group_id" int4 NOT NULL,
  "language_code" varchar(5) COLLATE "pg_catalog"."default" NOT NULL,
  "group_name" text COLLATE "pg_catalog"."default" NOT NULL
)
;

-- ----------------------------
-- Table structure for eionet_nrcs
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."eionet_nrcs";
CREATE TABLE "reporting"."eionet_nrcs" (
  "id_nrc" int4 NOT NULL,
  "salutation" varchar(255) COLLATE "pg_catalog"."default",
  "name" varchar(255) COLLATE "pg_catalog"."default",
  "email" varchar(255) COLLATE "pg_catalog"."default"
)
;

-- ----------------------------
-- Table structure for eionet_nrcs_eionet_groups
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."eionet_nrcs_eionet_groups";
CREATE TABLE "reporting"."eionet_nrcs_eionet_groups" (
  "eionet_nrc_id" int4 NOT NULL,
  "eionet_group_id" int4 NOT NULL
)
;

-- ----------------------------
-- Table structure for eionet_nrcs_obligation_reporters
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."eionet_nrcs_obligation_reporters";
CREATE TABLE "reporting"."eionet_nrcs_obligation_reporters" (
  "eionet_nrc_id" int4 NOT NULL,
  "obligations_id" int4 NOT NULL
)
;

-- ----------------------------
-- Table structure for eionet_nrcs_stakeholders
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."eionet_nrcs_stakeholders";
CREATE TABLE "reporting"."eionet_nrcs_stakeholders" (
  "eionet_nrc_id" int4 NOT NULL,
  "stakeholder_id" int4 NOT NULL
)
;
COMMENT ON COLUMN "reporting"."eionet_nrcs_stakeholders"."eionet_nrc_id" IS 'Foreign key to the eionet_nrcs table';
COMMENT ON COLUMN "reporting"."eionet_nrcs_stakeholders"."stakeholder_id" IS 'Foreign key to the stakeholders table';

-- ----------------------------
-- Table structure for eurostat_dataflows
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."eurostat_dataflows";
CREATE TABLE "reporting"."eurostat_dataflows" (
  "id" int4 NOT NULL,
  "obligation_id" int4 NOT NULL,
  "eurostat_metadata_link" text COLLATE "pg_catalog"."default",
  "eu_regulation_link" text COLLATE "pg_catalog"."default",
  "year_start" int4,
  "year_end" int4,
  "bih_data" bool,
  "bih_row" bool,
  "non_eu_data" bool,
  "non_eu_countries" text COLLATE "pg_catalog"."default",
  "eurostat_link" text COLLATE "pg_catalog"."default"
)
;

-- ----------------------------
-- Table structure for eurostat_dataflows_timeline
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."eurostat_dataflows_timeline";
CREATE TABLE "reporting"."eurostat_dataflows_timeline" (
  "id" int4 NOT NULL DEFAULT nextval('"reporting".eurostat_dataflows_timeline_id_seq'::regclass),
  "obligation_id" int4 NOT NULL,
  "delivery_year" int4,
  "local_path" text COLLATE "pg_catalog"."default"
)
;

-- ----------------------------
-- Table structure for files_content
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."files_content";
CREATE TABLE "reporting"."files_content" (
  "id" int4 NOT NULL DEFAULT nextval('"reporting".files_content_id_seq'::regclass),
  "obligation_id" int4,
  "file_id" int4,
  "content" text COLLATE "pg_catalog"."default",
  "language_code" varchar(2) COLLATE "pg_catalog"."default" DEFAULT 'en'::character varying
)
;

-- ----------------------------
-- Table structure for files_details
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."files_details";
CREATE TABLE "reporting"."files_details" (
  "id" int4 NOT NULL DEFAULT nextval('"reporting".files_details_id_seq'::regclass),
  "obligation_id" int4,
  "file_name" varchar(255) COLLATE "pg_catalog"."default" NOT NULL,
  "subfolder" varchar(255) COLLATE "pg_catalog"."default",
  "file_type" varchar(50) COLLATE "pg_catalog"."default",
  "file_path" varchar(255) COLLATE "pg_catalog"."default",
  "file_size" int8
)
;

-- ----------------------------
-- Table structure for files_obligations
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."files_obligations";
CREATE TABLE "reporting"."files_obligations" (
  "id" int4 NOT NULL DEFAULT nextval('"reporting".files_obligations_id_seq'::regclass),
  "id_rod" varchar(50) COLLATE "pg_catalog"."default" NOT NULL,
  "folder_name" varchar(255) COLLATE "pg_catalog"."default" NOT NULL,
  "path" varchar(255) COLLATE "pg_catalog"."default" NOT NULL
)
;

-- ----------------------------
-- Table structure for files_web_links
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."files_web_links";
CREATE TABLE "reporting"."files_web_links" (
  "id" int4 NOT NULL DEFAULT nextval('"reporting".files_web_links_id_seq'::regclass),
  "obligation_id" int4,
  "file_id" int4,
  "link_title" varchar(255) COLLATE "pg_catalog"."default" NOT NULL,
  "link_url" text COLLATE "pg_catalog"."default" NOT NULL,
  "language_code" varchar(2) COLLATE "pg_catalog"."default" DEFAULT 'en'::character varying
)
;

-- ----------------------------
-- Table structure for frequencies
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."frequencies";
CREATE TABLE "reporting"."frequencies" (
  "id" int4 NOT NULL DEFAULT nextval('"reporting".frequencies_id_seq'::regclass),
  "slug" varchar(255) COLLATE "pg_catalog"."default" NOT NULL
)
;

-- ----------------------------
-- Table structure for frequency_translations
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."frequency_translations";
CREATE TABLE "reporting"."frequency_translations" (
  "id" int4 NOT NULL DEFAULT nextval('"reporting".frequency_translations_id_seq'::regclass),
  "frequency_id" int4 NOT NULL,
  "language_code" varchar(5) COLLATE "pg_catalog"."default" NOT NULL,
  "name" varchar(255) COLLATE "pg_catalog"."default" NOT NULL
)
;

-- ----------------------------
-- Table structure for obligation_topics
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."obligation_topics";
CREATE TABLE "reporting"."obligation_topics" (
  "obligation_id" int4 NOT NULL,
  "topic_id" int4 NOT NULL
)
;

-- ----------------------------
-- Table structure for obligation_translations
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."obligation_translations";
CREATE TABLE "reporting"."obligation_translations" (
  "id" int4 NOT NULL DEFAULT nextval('"reporting".obligation_translations_id_seq'::regclass),
  "obligation_id" int4 NOT NULL,
  "language_code" varchar(5) COLLATE "pg_catalog"."default" NOT NULL,
  "name" text COLLATE "pg_catalog"."default" NOT NULL,
  "description_rod" text COLLATE "pg_catalog"."default",
  "legal_instrument_rod" text COLLATE "pg_catalog"."default"
)
;

-- ----------------------------
-- Table structure for obligation_visualizations
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."obligation_visualizations";
CREATE TABLE "reporting"."obligation_visualizations" (
  "id" int4 NOT NULL DEFAULT nextval('"reporting".obligation_visualizations_id_seq'::regclass),
  "obligation_id" int4 NOT NULL,
  "view_type" varchar(20) COLLATE "pg_catalog"."default" NOT NULL,
  "title" text COLLATE "pg_catalog"."default" NOT NULL,
  "description" text COLLATE "pg_catalog"."default",
  "config_json" jsonb NOT NULL,
  "is_active" bool DEFAULT true,
  "sort_order" int4 DEFAULT 0
)
;

-- ----------------------------
-- Table structure for obligations
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."obligations";
CREATE TABLE "reporting"."obligations" (
  "id" int4 NOT NULL,
  "url_rod" text COLLATE "pg_catalog"."default",
  "legal_instrument_link_rod" text COLLATE "pg_catalog"."default",
  "deadline" text COLLATE "pg_catalog"."default",
  "scoring" varchar(50) COLLATE "pg_catalog"."default",
  "priority" "reporting"."obligation_priority_enum",
  "status" "reporting"."obligation_status_enum",
  "comments" text COLLATE "pg_catalog"."default",
  "reporting_body_id" int4,
  "frequency_id" int4,
  "data_flow_type_id" int4,
  "id_rod" int4
)
;

-- ----------------------------
-- Table structure for obligations_stakeholders
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."obligations_stakeholders";
CREATE TABLE "reporting"."obligations_stakeholders" (
  "obligation_id" int4 NOT NULL,
  "stakeholder_id" int4 NOT NULL
)
;

-- ----------------------------
-- Table structure for reporting_bodies
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."reporting_bodies";
CREATE TABLE "reporting"."reporting_bodies" (
  "id" int4 NOT NULL DEFAULT nextval('"reporting".reporting_bodies_id_seq'::regclass),
  "slug" varchar(255) COLLATE "pg_catalog"."default" NOT NULL,
  "url" text COLLATE "pg_catalog"."default"
)
;

-- ----------------------------
-- Table structure for reporting_body_translations
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."reporting_body_translations";
CREATE TABLE "reporting"."reporting_body_translations" (
  "id" int4 NOT NULL DEFAULT nextval('"reporting".reporting_body_translations_id_seq'::regclass),
  "reporting_body_id" int4 NOT NULL,
  "language_code" varchar(5) COLLATE "pg_catalog"."default" NOT NULL,
  "name" varchar(255) COLLATE "pg_catalog"."default" NOT NULL
)
;

-- ----------------------------
-- Table structure for stakeholder_translations
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."stakeholder_translations";
CREATE TABLE "reporting"."stakeholder_translations" (
  "id" int4 NOT NULL DEFAULT nextval('"reporting".stakeholder_translations_id_seq'::regclass),
  "stakeholder_id" int4 NOT NULL,
  "language_code" varchar(5) COLLATE "pg_catalog"."default" NOT NULL,
  "name" varchar(255) COLLATE "pg_catalog"."default" NOT NULL
)
;

-- ----------------------------
-- Table structure for stakeholders
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."stakeholders";
CREATE TABLE "reporting"."stakeholders" (
  "id" int4 NOT NULL,
  "name" varchar(255) COLLATE "pg_catalog"."default" NOT NULL,
  "level" "reporting"."stakeholder_level_enum",
  "stakeholder_level" int4,
  "NFP" bool NOT NULL DEFAULT false,
  "entity_type" int4,
  "role_slug" text COLLATE "pg_catalog"."default",
  "additional_role_slug" text COLLATE "pg_catalog"."default"
)
;

-- ----------------------------
-- Table structure for topic_translations
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."topic_translations";
CREATE TABLE "reporting"."topic_translations" (
  "id" int4 NOT NULL DEFAULT nextval('"reporting".topic_translations_id_seq'::regclass),
  "topic_id" int4 NOT NULL,
  "language_code" varchar(5) COLLATE "pg_catalog"."default" NOT NULL,
  "name" varchar(255) COLLATE "pg_catalog"."default" NOT NULL
)
;

-- ----------------------------
-- Table structure for topics
-- ----------------------------
DROP TABLE IF EXISTS "reporting"."topics";
CREATE TABLE "reporting"."topics" (
  "id" int4 NOT NULL DEFAULT nextval('"reporting".topics_id_seq'::regclass),
  "slug" varchar(255) COLLATE "pg_catalog"."default" NOT NULL,
  "theme" varchar(255) COLLATE "pg_catalog"."default",
  "icon_path" varchar(255) COLLATE "pg_catalog"."default"
)
;

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "reporting"."data_flow_type_translations_id_seq"
OWNED BY "reporting"."data_flow_type_translations"."id";
SELECT setval('"reporting"."data_flow_type_translations_id_seq"', 16, true);

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "reporting"."data_flow_types_id_seq"
OWNED BY "reporting"."data_flow_types"."id";
SELECT setval('"reporting"."data_flow_types_id_seq"', 4, true);

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "reporting"."eionet_dataflows_timeline_id_seq"
OWNED BY "reporting"."eionet_dataflows_timeline"."id";
SELECT setval('"reporting"."eionet_dataflows_timeline_id_seq"', 11, true);

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "reporting"."eionet_groups_id_group_seq"
OWNED BY "reporting"."eionet_groups"."id_group";
SELECT setval('"reporting"."eionet_groups_id_group_seq"', 45, true);

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "reporting"."eionet_groups_translations_id_seq"
OWNED BY "reporting"."eionet_groups_translations"."id";
SELECT setval('"reporting"."eionet_groups_translations_id_seq"', 322, true);

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "reporting"."eurostat_dataflows_timeline_id_seq"
OWNED BY "reporting"."eurostat_dataflows_timeline"."id";
SELECT setval('"reporting"."eurostat_dataflows_timeline_id_seq"', 1, false);

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "reporting"."files_content_id_seq"
OWNED BY "reporting"."files_content"."id";
SELECT setval('"reporting"."files_content_id_seq"', 71, true);

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "reporting"."files_details_id_seq"
OWNED BY "reporting"."files_details"."id";
SELECT setval('"reporting"."files_details_id_seq"', 1164, true);

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "reporting"."files_obligations_id_seq"
OWNED BY "reporting"."files_obligations"."id";
SELECT setval('"reporting"."files_obligations_id_seq"', 126, true);

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "reporting"."files_web_links_id_seq"
OWNED BY "reporting"."files_web_links"."id";
SELECT setval('"reporting"."files_web_links_id_seq"', 141, true);

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "reporting"."frequencies_id_seq"
OWNED BY "reporting"."frequencies"."id";
SELECT setval('"reporting"."frequencies_id_seq"', 20, true);

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "reporting"."frequency_translations_id_seq"
OWNED BY "reporting"."frequency_translations"."id";
SELECT setval('"reporting"."frequency_translations_id_seq"', 80, true);

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "reporting"."obligation_translations_id_seq"
OWNED BY "reporting"."obligation_translations"."id";
SELECT setval('"reporting"."obligation_translations_id_seq"', 1574, true);

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "reporting"."obligation_visualizations_id_seq"
OWNED BY "reporting"."obligation_visualizations"."id";
SELECT setval('"reporting"."obligation_visualizations_id_seq"', 8, true);

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "reporting"."reporting_bodies_id_seq"
OWNED BY "reporting"."reporting_bodies"."id";
SELECT setval('"reporting"."reporting_bodies_id_seq"', 27, true);

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "reporting"."reporting_body_translations_id_seq"
OWNED BY "reporting"."reporting_body_translations"."id";
SELECT setval('"reporting"."reporting_body_translations_id_seq"', 108, true);

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "reporting"."stakeholder_translations_id_seq"
OWNED BY "reporting"."stakeholder_translations"."id";
SELECT setval('"reporting"."stakeholder_translations_id_seq"', 29, true);

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "reporting"."topic_translations_id_seq"
OWNED BY "reporting"."topic_translations"."id";
SELECT setval('"reporting"."topic_translations_id_seq"', 142, true);

-- ----------------------------
-- Alter sequences owned by
-- ----------------------------
ALTER SEQUENCE "reporting"."topics_id_seq"
OWNED BY "reporting"."topics"."id";
SELECT setval('"reporting"."topics_id_seq"', 30, true);

-- ----------------------------
-- Uniques structure for table convention_dataflows
-- ----------------------------
ALTER TABLE "reporting"."convention_dataflows" ADD CONSTRAINT "convention_dataflows_obligation_id_key" UNIQUE ("obligation_id");

-- ----------------------------
-- Primary Key structure for table convention_dataflows
-- ----------------------------
ALTER TABLE "reporting"."convention_dataflows" ADD CONSTRAINT "convention_dataflows_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Primary Key structure for table convention_dataflows_timeline
-- ----------------------------
ALTER TABLE "reporting"."convention_dataflows_timeline" ADD CONSTRAINT "convention_dataflows_timeline_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Uniques structure for table data_flow_type_translations
-- ----------------------------
ALTER TABLE "reporting"."data_flow_type_translations" ADD CONSTRAINT "data_flow_type_translations_data_flow_type_id_language_code_key" UNIQUE ("data_flow_type_id", "language_code");

-- ----------------------------
-- Primary Key structure for table data_flow_type_translations
-- ----------------------------
ALTER TABLE "reporting"."data_flow_type_translations" ADD CONSTRAINT "data_flow_type_translations_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Uniques structure for table data_flow_types
-- ----------------------------
ALTER TABLE "reporting"."data_flow_types" ADD CONSTRAINT "data_flow_types_slug_key" UNIQUE ("slug");

-- ----------------------------
-- Primary Key structure for table data_flow_types
-- ----------------------------
ALTER TABLE "reporting"."data_flow_types" ADD CONSTRAINT "data_flow_types_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Uniques structure for table eionet_dataflows
-- ----------------------------
ALTER TABLE "reporting"."eionet_dataflows" ADD CONSTRAINT "eionet_dataflows_obligation_id_key" UNIQUE ("obligation_id");

-- ----------------------------
-- Primary Key structure for table eionet_dataflows
-- ----------------------------
ALTER TABLE "reporting"."eionet_dataflows" ADD CONSTRAINT "eionet_dataflows_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Primary Key structure for table eionet_dataflows_timeline
-- ----------------------------
ALTER TABLE "reporting"."eionet_dataflows_timeline" ADD CONSTRAINT "eionet_dataflows_timeline_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Uniques structure for table eionet_groups
-- ----------------------------
ALTER TABLE "reporting"."eionet_groups" ADD CONSTRAINT "eionet_groups_slug_key" UNIQUE ("slug");

-- ----------------------------
-- Primary Key structure for table eionet_groups
-- ----------------------------
ALTER TABLE "reporting"."eionet_groups" ADD CONSTRAINT "eionet_groups_pkey" PRIMARY KEY ("id_group");

-- ----------------------------
-- Uniques structure for table eionet_groups_translations
-- ----------------------------
ALTER TABLE "reporting"."eionet_groups_translations" ADD CONSTRAINT "eionet_groups_translations_eionet_group_id_language_code_key" UNIQUE ("eionet_group_id", "language_code");

-- ----------------------------
-- Primary Key structure for table eionet_groups_translations
-- ----------------------------
ALTER TABLE "reporting"."eionet_groups_translations" ADD CONSTRAINT "eionet_groups_translations_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Primary Key structure for table eionet_nrcs
-- ----------------------------
ALTER TABLE "reporting"."eionet_nrcs" ADD CONSTRAINT "eionet_nrcs_pkey" PRIMARY KEY ("id_nrc");

-- ----------------------------
-- Primary Key structure for table eionet_nrcs_eionet_groups
-- ----------------------------
ALTER TABLE "reporting"."eionet_nrcs_eionet_groups" ADD CONSTRAINT "eionet_nrcs_eionet_groups_pkey" PRIMARY KEY ("eionet_nrc_id", "eionet_group_id");

-- ----------------------------
-- Primary Key structure for table eionet_nrcs_obligation_reporters
-- ----------------------------
ALTER TABLE "reporting"."eionet_nrcs_obligation_reporters" ADD CONSTRAINT "eionet_nrcs_obligations_pkey" PRIMARY KEY ("eionet_nrc_id", "obligations_id");

-- ----------------------------
-- Primary Key structure for table eionet_nrcs_stakeholders
-- ----------------------------
ALTER TABLE "reporting"."eionet_nrcs_stakeholders" ADD CONSTRAINT "eionet_nrcs_stakeholders_pkey" PRIMARY KEY ("eionet_nrc_id", "stakeholder_id");

-- ----------------------------
-- Uniques structure for table eurostat_dataflows
-- ----------------------------
ALTER TABLE "reporting"."eurostat_dataflows" ADD CONSTRAINT "eurostat_dataflows_obligation_id_key" UNIQUE ("obligation_id");

-- ----------------------------
-- Primary Key structure for table eurostat_dataflows
-- ----------------------------
ALTER TABLE "reporting"."eurostat_dataflows" ADD CONSTRAINT "eurostat_dataflows_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Primary Key structure for table eurostat_dataflows_timeline
-- ----------------------------
ALTER TABLE "reporting"."eurostat_dataflows_timeline" ADD CONSTRAINT "eurostat_dataflows_timeline_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Primary Key structure for table files_content
-- ----------------------------
ALTER TABLE "reporting"."files_content" ADD CONSTRAINT "files_content_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Primary Key structure for table files_details
-- ----------------------------
ALTER TABLE "reporting"."files_details" ADD CONSTRAINT "files_details_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Uniques structure for table files_obligations
-- ----------------------------
ALTER TABLE "reporting"."files_obligations" ADD CONSTRAINT "unique_id_rod" UNIQUE ("id_rod");

-- ----------------------------
-- Primary Key structure for table files_obligations
-- ----------------------------
ALTER TABLE "reporting"."files_obligations" ADD CONSTRAINT "files_obligations_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Primary Key structure for table files_web_links
-- ----------------------------
ALTER TABLE "reporting"."files_web_links" ADD CONSTRAINT "files_web_links_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Uniques structure for table frequencies
-- ----------------------------
ALTER TABLE "reporting"."frequencies" ADD CONSTRAINT "frequencies_slug_key" UNIQUE ("slug");

-- ----------------------------
-- Primary Key structure for table frequencies
-- ----------------------------
ALTER TABLE "reporting"."frequencies" ADD CONSTRAINT "frequencies_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Uniques structure for table frequency_translations
-- ----------------------------
ALTER TABLE "reporting"."frequency_translations" ADD CONSTRAINT "frequency_translations_frequency_id_language_code_key" UNIQUE ("frequency_id", "language_code");

-- ----------------------------
-- Primary Key structure for table frequency_translations
-- ----------------------------
ALTER TABLE "reporting"."frequency_translations" ADD CONSTRAINT "frequency_translations_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Primary Key structure for table obligation_topics
-- ----------------------------
ALTER TABLE "reporting"."obligation_topics" ADD CONSTRAINT "obligation_topics_pkey" PRIMARY KEY ("obligation_id", "topic_id");

-- ----------------------------
-- Uniques structure for table obligation_translations
-- ----------------------------
ALTER TABLE "reporting"."obligation_translations" ADD CONSTRAINT "obligation_translations_obligation_id_language_code_key" UNIQUE ("obligation_id", "language_code");

-- ----------------------------
-- Primary Key structure for table obligation_translations
-- ----------------------------
ALTER TABLE "reporting"."obligation_translations" ADD CONSTRAINT "obligation_translations_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Indexes structure for table obligation_visualizations
-- ----------------------------
CREATE INDEX "idx_obligation_visualizations_active" ON "reporting"."obligation_visualizations" USING btree (
  "is_active" "pg_catalog"."bool_ops" ASC NULLS LAST
);
CREATE INDEX "idx_obligation_visualizations_obligation_id" ON "reporting"."obligation_visualizations" USING btree (
  "obligation_id" "pg_catalog"."int4_ops" ASC NULLS LAST
);
CREATE INDEX "idx_obligation_visualizations_view_type" ON "reporting"."obligation_visualizations" USING btree (
  "view_type" COLLATE "pg_catalog"."default" "pg_catalog"."text_ops" ASC NULLS LAST
);

-- ----------------------------
-- Checks structure for table obligation_visualizations
-- ----------------------------
ALTER TABLE "reporting"."obligation_visualizations" ADD CONSTRAINT "check_view_type" CHECK (view_type::text = ANY (ARRAY['map'::character varying, 'chart'::character varying, 'table'::character varying]::text[]));

-- ----------------------------
-- Primary Key structure for table obligation_visualizations
-- ----------------------------
ALTER TABLE "reporting"."obligation_visualizations" ADD CONSTRAINT "obligation_visualizations_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Uniques structure for table obligations
-- ----------------------------
ALTER TABLE "reporting"."obligations" ADD CONSTRAINT "unique_obligations_id_rod" UNIQUE ("id_rod");
ALTER TABLE "reporting"."obligations" ADD CONSTRAINT "unique_obligations_id_rod_files" UNIQUE ("id_rod");
ALTER TABLE "reporting"."obligations" ADD CONSTRAINT "unique_obligations_id_rod_files_1" UNIQUE ("id_rod");
ALTER TABLE "reporting"."obligations" ADD CONSTRAINT "unique_obligations_id_rod_files_2" UNIQUE ("id_rod");
ALTER TABLE "reporting"."obligations" ADD CONSTRAINT "unique_obligations_id_rod_files_3" UNIQUE ("id_rod");
ALTER TABLE "reporting"."obligations" ADD CONSTRAINT "unique_obligations_id_rod_files_4" UNIQUE ("id_rod");

-- ----------------------------
-- Primary Key structure for table obligations
-- ----------------------------
ALTER TABLE "reporting"."obligations" ADD CONSTRAINT "obligations_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Uniques structure for table reporting_bodies
-- ----------------------------
ALTER TABLE "reporting"."reporting_bodies" ADD CONSTRAINT "reporting_bodies_slug_key" UNIQUE ("slug");

-- ----------------------------
-- Primary Key structure for table reporting_bodies
-- ----------------------------
ALTER TABLE "reporting"."reporting_bodies" ADD CONSTRAINT "reporting_bodies_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Uniques structure for table reporting_body_translations
-- ----------------------------
ALTER TABLE "reporting"."reporting_body_translations" ADD CONSTRAINT "reporting_body_translations_reporting_body_id_language_code_key" UNIQUE ("reporting_body_id", "language_code");

-- ----------------------------
-- Primary Key structure for table reporting_body_translations
-- ----------------------------
ALTER TABLE "reporting"."reporting_body_translations" ADD CONSTRAINT "reporting_body_translations_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Uniques structure for table stakeholder_translations
-- ----------------------------
ALTER TABLE "reporting"."stakeholder_translations" ADD CONSTRAINT "stakeholder_translations_stakeholder_id_language_code_key" UNIQUE ("stakeholder_id", "language_code");

-- ----------------------------
-- Primary Key structure for table stakeholder_translations
-- ----------------------------
ALTER TABLE "reporting"."stakeholder_translations" ADD CONSTRAINT "stakeholder_translations_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Primary Key structure for table stakeholders
-- ----------------------------
ALTER TABLE "reporting"."stakeholders" ADD CONSTRAINT "stakeholders_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Uniques structure for table topic_translations
-- ----------------------------
ALTER TABLE "reporting"."topic_translations" ADD CONSTRAINT "topic_translations_topic_id_language_code_key" UNIQUE ("topic_id", "language_code");

-- ----------------------------
-- Primary Key structure for table topic_translations
-- ----------------------------
ALTER TABLE "reporting"."topic_translations" ADD CONSTRAINT "topic_translations_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Uniques structure for table topics
-- ----------------------------
ALTER TABLE "reporting"."topics" ADD CONSTRAINT "topics_slug_key" UNIQUE ("slug");

-- ----------------------------
-- Primary Key structure for table topics
-- ----------------------------
ALTER TABLE "reporting"."topics" ADD CONSTRAINT "topics_pkey" PRIMARY KEY ("id");

-- ----------------------------
-- Foreign Keys structure for table convention_dataflows
-- ----------------------------
ALTER TABLE "reporting"."convention_dataflows" ADD CONSTRAINT "convention_dataflows_obligation_id_fkey" FOREIGN KEY ("obligation_id") REFERENCES "reporting"."obligations" ("id") ON DELETE CASCADE ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table convention_dataflows_timeline
-- ----------------------------
ALTER TABLE "reporting"."convention_dataflows_timeline" ADD CONSTRAINT "convention_dataflows_timeline_obligation_id_fkey" FOREIGN KEY ("obligation_id") REFERENCES "reporting"."obligations" ("id") ON DELETE CASCADE ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table data_flow_type_translations
-- ----------------------------
ALTER TABLE "reporting"."data_flow_type_translations" ADD CONSTRAINT "data_flow_type_translations_data_flow_type_id_fkey" FOREIGN KEY ("data_flow_type_id") REFERENCES "reporting"."data_flow_types" ("id") ON DELETE CASCADE ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table eionet_dataflows
-- ----------------------------
ALTER TABLE "reporting"."eionet_dataflows" ADD CONSTRAINT "eionet_dataflows_obligation_id_fkey" FOREIGN KEY ("obligation_id") REFERENCES "reporting"."obligations" ("id") ON DELETE CASCADE ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table eionet_dataflows_timeline
-- ----------------------------
ALTER TABLE "reporting"."eionet_dataflows_timeline" ADD CONSTRAINT "eionet_dataflows_timeline_obligation_id_fkey" FOREIGN KEY ("obligation_id") REFERENCES "reporting"."obligations" ("id") ON DELETE CASCADE ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table eionet_groups_translations
-- ----------------------------
ALTER TABLE "reporting"."eionet_groups_translations" ADD CONSTRAINT "fk_eionet_group" FOREIGN KEY ("eionet_group_id") REFERENCES "reporting"."eionet_groups" ("id_group") ON DELETE CASCADE ON UPDATE NO ACTION;
ALTER TABLE "reporting"."eionet_groups_translations" ADD CONSTRAINT "fk_language" FOREIGN KEY ("language_code") REFERENCES "cms"."languages" ("code") ON DELETE CASCADE ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table eionet_nrcs_eionet_groups
-- ----------------------------
ALTER TABLE "reporting"."eionet_nrcs_eionet_groups" ADD CONSTRAINT "fk_eionet_groups" FOREIGN KEY ("eionet_group_id") REFERENCES "reporting"."eionet_groups" ("id_group") ON DELETE CASCADE ON UPDATE NO ACTION;
ALTER TABLE "reporting"."eionet_nrcs_eionet_groups" ADD CONSTRAINT "fk_eionet_nrcs" FOREIGN KEY ("eionet_nrc_id") REFERENCES "reporting"."eionet_nrcs" ("id_nrc") ON DELETE CASCADE ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table eionet_nrcs_obligation_reporters
-- ----------------------------
ALTER TABLE "reporting"."eionet_nrcs_obligation_reporters" ADD CONSTRAINT "fk_eionet_nrcs_1" FOREIGN KEY ("eionet_nrc_id") REFERENCES "reporting"."eionet_nrcs" ("id_nrc") ON DELETE CASCADE ON UPDATE NO ACTION;
ALTER TABLE "reporting"."eionet_nrcs_obligation_reporters" ADD CONSTRAINT "fk_eionet_obligations" FOREIGN KEY ("obligations_id") REFERENCES "reporting"."obligations" ("id") ON DELETE CASCADE ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table eionet_nrcs_stakeholders
-- ----------------------------
ALTER TABLE "reporting"."eionet_nrcs_stakeholders" ADD CONSTRAINT "fk_eionet_nrcs" FOREIGN KEY ("eionet_nrc_id") REFERENCES "reporting"."eionet_nrcs" ("id_nrc") ON DELETE CASCADE ON UPDATE NO ACTION;
ALTER TABLE "reporting"."eionet_nrcs_stakeholders" ADD CONSTRAINT "fk_stakeholders" FOREIGN KEY ("stakeholder_id") REFERENCES "reporting"."stakeholders" ("id") ON DELETE CASCADE ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table eurostat_dataflows
-- ----------------------------
ALTER TABLE "reporting"."eurostat_dataflows" ADD CONSTRAINT "eurostat_dataflows_obligation_id_fkey" FOREIGN KEY ("obligation_id") REFERENCES "reporting"."obligations" ("id") ON DELETE CASCADE ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table eurostat_dataflows_timeline
-- ----------------------------
ALTER TABLE "reporting"."eurostat_dataflows_timeline" ADD CONSTRAINT "eurostat_dataflows_timeline_obligation_id_fkey" FOREIGN KEY ("obligation_id") REFERENCES "reporting"."obligations" ("id") ON DELETE CASCADE ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table files_content
-- ----------------------------
ALTER TABLE "reporting"."files_content" ADD CONSTRAINT "files_content_file_id_fkey" FOREIGN KEY ("file_id") REFERENCES "reporting"."files_details" ("id") ON DELETE NO ACTION ON UPDATE NO ACTION;
ALTER TABLE "reporting"."files_content" ADD CONSTRAINT "files_content_obligation_id_fkey" FOREIGN KEY ("obligation_id") REFERENCES "reporting"."files_obligations" ("id") ON DELETE NO ACTION ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table files_details
-- ----------------------------
ALTER TABLE "reporting"."files_details" ADD CONSTRAINT "files_details_obligation_id_fkey" FOREIGN KEY ("obligation_id") REFERENCES "reporting"."files_obligations" ("id") ON DELETE NO ACTION ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table files_web_links
-- ----------------------------
ALTER TABLE "reporting"."files_web_links" ADD CONSTRAINT "files_web_links_file_id_fkey" FOREIGN KEY ("file_id") REFERENCES "reporting"."files_details" ("id") ON DELETE NO ACTION ON UPDATE NO ACTION;
ALTER TABLE "reporting"."files_web_links" ADD CONSTRAINT "files_web_links_obligation_id_fkey" FOREIGN KEY ("obligation_id") REFERENCES "reporting"."files_obligations" ("id") ON DELETE NO ACTION ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table frequency_translations
-- ----------------------------
ALTER TABLE "reporting"."frequency_translations" ADD CONSTRAINT "frequency_translations_frequency_id_fkey" FOREIGN KEY ("frequency_id") REFERENCES "reporting"."frequencies" ("id") ON DELETE CASCADE ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table obligation_topics
-- ----------------------------
ALTER TABLE "reporting"."obligation_topics" ADD CONSTRAINT "obligation_topics_obligation_id_fkey" FOREIGN KEY ("obligation_id") REFERENCES "reporting"."obligations" ("id") ON DELETE CASCADE ON UPDATE NO ACTION;
ALTER TABLE "reporting"."obligation_topics" ADD CONSTRAINT "obligation_topics_topic_id_fkey" FOREIGN KEY ("topic_id") REFERENCES "reporting"."topics" ("id") ON DELETE CASCADE ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table obligation_translations
-- ----------------------------
ALTER TABLE "reporting"."obligation_translations" ADD CONSTRAINT "obligation_translations_obligation_id_fkey" FOREIGN KEY ("obligation_id") REFERENCES "reporting"."obligations" ("id") ON DELETE CASCADE ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table obligation_visualizations
-- ----------------------------
ALTER TABLE "reporting"."obligation_visualizations" ADD CONSTRAINT "fk_obligation_visualizations_obligation" FOREIGN KEY ("obligation_id") REFERENCES "reporting"."obligations" ("id") ON DELETE CASCADE ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table obligations
-- ----------------------------
ALTER TABLE "reporting"."obligations" ADD CONSTRAINT "fk_data_flow_type" FOREIGN KEY ("data_flow_type_id") REFERENCES "reporting"."data_flow_types" ("id") ON DELETE NO ACTION ON UPDATE NO ACTION;
ALTER TABLE "reporting"."obligations" ADD CONSTRAINT "fk_frequency" FOREIGN KEY ("frequency_id") REFERENCES "reporting"."frequencies" ("id") ON DELETE NO ACTION ON UPDATE NO ACTION;
ALTER TABLE "reporting"."obligations" ADD CONSTRAINT "fk_reporting_body" FOREIGN KEY ("reporting_body_id") REFERENCES "reporting"."reporting_bodies" ("id") ON DELETE NO ACTION ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table obligations_stakeholders
-- ----------------------------
ALTER TABLE "reporting"."obligations_stakeholders" ADD CONSTRAINT "obligations_providers_data_provider_id_fkey" FOREIGN KEY ("stakeholder_id") REFERENCES "reporting"."stakeholders" ("id") ON DELETE CASCADE ON UPDATE NO ACTION;
ALTER TABLE "reporting"."obligations_stakeholders" ADD CONSTRAINT "obligations_providers_reporting_obligation_id_fkey" FOREIGN KEY ("obligation_id") REFERENCES "reporting"."obligations" ("id") ON DELETE CASCADE ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table reporting_body_translations
-- ----------------------------
ALTER TABLE "reporting"."reporting_body_translations" ADD CONSTRAINT "reporting_body_translations_reporting_body_id_fkey" FOREIGN KEY ("reporting_body_id") REFERENCES "reporting"."reporting_bodies" ("id") ON DELETE CASCADE ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table stakeholder_translations
-- ----------------------------
ALTER TABLE "reporting"."stakeholder_translations" ADD CONSTRAINT "fk_language" FOREIGN KEY ("language_code") REFERENCES "cms"."languages" ("code") ON DELETE CASCADE ON UPDATE NO ACTION;
ALTER TABLE "reporting"."stakeholder_translations" ADD CONSTRAINT "fk_stakeholder" FOREIGN KEY ("stakeholder_id") REFERENCES "reporting"."stakeholders" ("id") ON DELETE CASCADE ON UPDATE NO ACTION;

-- ----------------------------
-- Foreign Keys structure for table topic_translations
-- ----------------------------
ALTER TABLE "reporting"."topic_translations" ADD CONSTRAINT "topic_translations_topic_id_fkey" FOREIGN KEY ("topic_id") REFERENCES "reporting"."topics" ("id") ON DELETE CASCADE ON UPDATE NO ACTION;
