```sql
-- Master Tables (m_ prefix)

CREATE TABLE "public"."m_activity" (
    "act_guid" uuid NOT NULL,
    "act_name" varchar NOT NULL,
    "act_seq" varchar NOT NULL,
    "act_color" varchar NOT NULL,
    "act_logo" varchar NOT NULL,
    "act_status" varchar NOT NULL,
    "act_created_date" timestamptz NOT NULL,
    "act_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("act_guid")
);

CREATE TABLE "public"."m_channel" (
    "channel_guid" uuid NOT NULL,
    "channel_code" varchar NOT NULL,
    "channel_name" varchar NOT NULL,
    "channel_logo" varchar NOT NULL,
    "channel_api_key01" varchar NOT NULL,
    "channel_api_key02" varchar NOT NULL,
    "channel_status" varchar NOT NULL,
    "channel_created_date" timestamptz NOT NULL,
    "channel_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("channel_guid")
);

CREATE TABLE "public"."m_commu_function" (
    "commu_func_guid" uuid NOT NULL,
    "commu_func_name" varchar NOT NULL,
    "commu_func_code" varchar NOT NULL,
    "commu_func_seq" integer NOT NULL,
    "commu_func_status" varchar NOT NULL,
    "commu_func_created_date" timestamptz NOT NULL,
    "commu_func_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("commu_func_guid")
);

CREATE TABLE "public"."m_event_role" (
    "event_role_guid" uuid NOT NULL,
    "event_role_code" varchar NOT NULL,
    "event_role_name" varchar NOT NULL,
    "event_role_status" varchar NOT NULL,
    "event_role_created_date" timestamptz NOT NULL,
    "event_role_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("event_role_guid")
);

CREATE TABLE "public"."m_kpi" (
    "kpi_guid" uuid NOT NULL,
    "kpi_name" varchar NOT NULL,
    "kpi_status" varchar NOT NULL,
    "kpi_created_date" timestamptz NOT NULL,
    "kpi_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("kpi_guid")
);

CREATE TABLE "public"."m_kpi_unit" (
    "kpi_unit_guid" uuid NOT NULL,
    "kpi_unit_name" varchar NOT NULL,
    "kpi_unit_status" varchar NOT NULL,
    "kpi_unit_created_date" timestamptz NOT NULL,
    "kpi_unit_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("kpi_unit_guid")
);

CREATE TABLE "public"."m_organize" (
    "org_guid" uuid NOT NULL,
    "org_owner_guid" uuid NOT NULL,
    "org_type_guid" uuid NOT NULL,
    "org_name" varchar NOT NULL,
    "org_status" varchar NOT NULL,
    "org_remark" varchar NOT NULL,
    "org_created_date" timestamptz NOT NULL,
    "org_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("org_guid")
);

CREATE TABLE "public"."m_organize_authorize" (
    "org_auth_guid" uuid NOT NULL,
    "org_auth_name" varchar NOT NULL,
    "org_auth_code" varchar NOT NULL,
    "org_auth_seq" integer NOT NULL,
    "org_auth_status" varchar NOT NULL,
    "org_auth_remark" varchar NOT NULL,
    "org_auth_created_date" timestamptz NOT NULL,
    "org_auth_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("org_auth_guid")
);

CREATE TABLE "public"."m_organize_log" (
    "org_log_guid" uuid NOT NULL,
    "org_log_user_guid" uuid NOT NULL,
    "org_log_activity" varchar NOT NULL,
    "org_log_status" varchar NOT NULL,
    "org_log_remark" varchar NOT NULL,
    "org_log_created_date" timestamptz NOT NULL,
    "org_log_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("org_log_guid")
);

CREATE TABLE "public"."m_organize_team" (
    "org_team_guid" uuid NOT NULL,
    "org_team_org_guid" uuid NOT NULL,
    "org_team_name" varchar NOT NULL,
    "org_team_desc" varchar NOT NULL,
    "org_team_status" varchar NOT NULL,
    "org_team_remark" varchar NOT NULL,
    "org_team_created_date" timestamptz NOT NULL,
    "org_team_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("org_team_guid")
);

CREATE TABLE "public"."m_organize_team_authorize" (
    "org_team_auth_guid" uuid NOT NULL,
    "org_team_auth_org_team_guid" uuid NOT NULL,
    "org_team_auth_auth_guid" uuid NOT NULL,
    "org_team_auth_status" varchar NOT NULL,
    "org_team_auth_remark" varchar NOT NULL,
    "org_team_auth_created_date" timestamptz NOT NULL,
    "org_team_auth_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("org_team_auth_guid")
);

CREATE TABLE "public"."m_organize_team_member" (
    "org_team_member_guid" uuid NOT NULL,
    "org_team_member_org_team_guid" uuid NOT NULL,
    "org_team_member_email" varchar NOT NULL,
    "org_team_member_invite_expire_date" timestamptz NOT NULL,
    "org_team_member_user_guid" uuid NOT NULL,
    "org_team_member_status" varchar NOT NULL,
    "org_team_member_remark" varchar NOT NULL,
    "org_team_member_created_date" timestamptz NOT NULL,
    "org_team_member_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("org_team_member_guid")
);

CREATE TABLE "public"."m_organize_type" (
    "org_type_guid" uuid NOT NULL,
    "org_type_name" varchar NOT NULL,
    "org_type_seq" integer NOT NULL,
    "org_type_status" varchar NOT NULL,
    "org_type_remark" varchar NOT NULL,
    "org_type_created_date" timestamptz NOT NULL,
    "org_type_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("org_type_guid")
);

CREATE TABLE "public"."m_role" (
    "role_guid" uuid NOT NULL,
    "role_code" varchar NOT NULL,
    "role_name" varchar NOT NULL,
    "role_seq" integer NOT NULL,
    "role_status" varchar NOT NULL,
    "role_remark" varchar NOT NULL,
    "role_created_date" timestamptz NOT NULL,
    "role_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("role_guid")
);

CREATE TABLE "public"."m_stage" (
    "stage_guid" uuid NOT NULL,
    "stage_name" varchar NOT NULL,
    "stage_seq" integer NOT NULL,
    "stage_color" varchar NOT NULL,
    "stage_style" varchar NOT NULL,
    "stage_status" varchar NOT NULL,
    "stage_created_date" timestamptz NOT NULL,
    "stage_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("stage_guid")
);

CREATE TABLE "public"."m_sub_activity" (
    "sub_act_guid" uuid NOT NULL,
    "sub_act_act_guid" uuid NOT NULL,
    "sub_act_name" varchar NOT NULL,
    "sub_act_seq" varchar NOT NULL,
    "sub_act_status" varchar NOT NULL,
    "sub_act_created_date" timestamptz NOT NULL,
    "sub_act_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("sub_act_guid")
);

CREATE TABLE "public"."m_task_category" (
    "taskcate_guid" uuid NOT NULL,
    "taskcate_name" varchar NOT NULL,
    "taskcate_seq" integer NOT NULL,
    "taskcate_status" varchar NOT NULL,
    "taskcate_created_date" timestamptz NOT NULL,
    "taskcate_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("taskcate_guid")
);

CREATE TABLE "public"."m_user" (
    "user_guid" uuid NOT NULL,
    "user_full_name" varchar NOT NULL,
    "user_nick_name" varchar NOT NULL,
    "user_email" varchar NOT NULL,
    "user_choose_theme" varchar NOT NULL,
    "user_id_name" varchar NOT NULL,
    "user_gender" varchar NOT NULL,
    "user_birthday" date NOT NULL,
    "user_password" varchar NOT NULL,
    "user_mobile" varchar NOT NULL,
    "user_status" varchar NOT NULL,
    "user_created_date" timestamptz NOT NULL,
    "user_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("user_guid")
);

CREATE TABLE "public"."m_user_channel" (
    "user_channel_guid" uuid NOT NULL,
    "user_channel_user_guid" uuid NOT NULL,
    "user_channel_channel_guid" uuid NOT NULL,
    "user_channel_key" varchar NOT NULL,
    "user_channel_status" varchar NOT NULL,
    "user_channel_created_date" timestamptz NOT NULL,
    "user_channel_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("user_channel_guid")
);

CREATE TABLE "public"."m_user_detail" (
    "user_det_guid" uuid NOT NULL,
    "user_det_user_guid" uuid NOT NULL,
    "user_det_started_date" date NOT NULL,
    "user_det_end_date" date NOT NULL,
    "user_det_organization" varchar NOT NULL,
    "user_det_based_location" varchar NOT NULL,
    "user_det_job_title" varchar NOT NULL,
    "user_det_status" varchar NOT NULL,
    "user_det_created_date" timestamptz NOT NULL,
    "user_det_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("user_det_guid")
);

-- Transaction Tables (t_ prefix)

CREATE TABLE "public"."t_event" (
    "event_guid" uuid NOT NULL,
    "event_name" varchar NOT NULL,
    "event_describe" varchar NOT NULL,
    "event_attendees" integer NOT NULL,
    "event_exhibitors" integer NOT NULL,
    "event_start_date" timestamptz NOT NULL,
    "event_end_date" timestamptz NOT NULL,
    "event_part_not_change" varchar NOT NULL,
    "event_status" varchar NOT NULL,
    "event_created_by" uuid NOT NULL,
    "event_updated_by" uuid NOT NULL,
    "event_created_date" timestamptz NOT NULL,
    "event_updated_date" timestamptz NOT NULL,
    "event_owner_org_guid" uuid NOT NULL,
    PRIMARY KEY ("event_guid")
);

CREATE TABLE "public"."t_event_activities" (
    "event_act_guid" uuid NOT NULL,
    "event_act_event_guid" uuid NOT NULL,
    "event_act_sub_act_guid" uuid NOT NULL,
    "event_act_created_date" timestamptz NOT NULL,
    "event_act_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("event_act_guid")
);

CREATE TABLE "public"."t_event_address" (
    "event_addr_guid" uuid NOT NULL,
    "event_addr_event_guid" uuid NOT NULL,
    "event_addr_is_primary" boolean NOT NULL,
    "event_addr_seq" integer NOT NULL,
    "event_addr_no" varchar NOT NULL,
    "event_addr_sub_district" uuid NOT NULL,
    "event_addr_district" uuid NOT NULL,
    "event_addr_province" uuid NOT NULL,
    "event_addr_gmap" varchar NOT NULL,
    "event_addr_created_date" timestamptz NOT NULL,
    "event_addr_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("event_addr_guid")
);

CREATE TABLE "public"."t_event_attach" (
    "event_attach_guid" uuid NOT NULL,
    "event_attach_keyguid" uuid NOT NULL,
    "event_attach_filename" varchar NOT NULL,
    "event_attach_filesize" float NOT NULL,
    "event_attach_filetype" varchar NOT NULL,
    "event_attach_url" varchar NOT NULL,
    "event_attach_created_date" timestamptz NOT NULL,
    "event_attach_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("event_attach_guid")
);

CREATE TABLE "public"."t_event_community" (
    "event_commu_guid" uuid NOT NULL,
    "event_commu_event_guid" uuid NOT NULL,
    "event_commu_title" varchar NOT NULL,
    "event_commu_sub_title" varchar NOT NULL,
    "event_commu_description" varchar NOT NULL,
    "event_commu_status" varchar NOT NULL,
    "event_commu_created_date" timestamptz NOT NULL,
    "event_commu_updated_date" timestamptz NOT NULL,
    "event_commu_created_by_member_guid" uuid NOT NULL,
    "event_commu_updated_by_member_guid" uuid NOT NULL,
    PRIMARY KEY ("event_commu_guid")
);

CREATE TABLE "public"."t_event_community_function" (
    "event_commu_func_guid" uuid NOT NULL,
    "event_commu_func_commu_guid" uuid NOT NULL,
    "event_commu_func_func_guid" varchar NOT NULL,
    "event_commu_func_status" varchar NOT NULL,
    "event_commu_func_created_date" timestamptz NOT NULL,
    "event_commu_func_updated_date" timestamptz NOT NULL,
    "event_commu_func_created_by_member_guid" uuid NOT NULL,
    "event_commu_func_updated_by_member_guid" uuid NOT NULL,
    PRIMARY KEY ("event_commu_func_guid")
);

CREATE TABLE "public"."t_event_drive" (
    "event_drive_guid" uuid NOT NULL,
    "event_drive_event_guid" uuid NOT NULL,
    "event_drive_event_key_guid" uuid NOT NULL,
    "event_drive_name" varchar NOT NULL,
    "event_drive_bucket_name" varchar NOT NULL,
    "event_drive_created_date" timestamptz NOT NULL,
    "event_drive_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("event_drive_guid")
);

CREATE TABLE "public"."t_event_drive_content" (
    "event_drive_content_guid" uuid NOT NULL,
    "event_drive_content_event_drive_guid" uuid NOT NULL,
    "event_drive_content_file_name" varchar NOT NULL,
    "event_drive_content_file_size" float NOT NULL,
    "event_drive_content_file_type" varchar NOT NULL,
    "event_drive_content_url" varchar NOT NULL,
    "event_drive_content_created_date" timestamptz NOT NULL,
    "event_drive_content_updated_date" timestamptz NOT NULL,
    "event_drive_content_created_by_member_guid" uuid NOT NULL,
    "event_drive_content_updated_by_member_guid" uuid NOT NULL,
    PRIMARY KEY ("event_drive_content_guid")
);

CREATE TABLE "public"."t_event_leaflet" (
    "event_ll_guid" uuid NOT NULL,
    "event_ll_event_guid" uuid NOT NULL,
    "event_ll_seq" integer NOT NULL,
    "event_ll_start_date" timestamptz NOT NULL,
    "event_ll_end_date" timestamptz NOT NULL,
    "event_ll_path" varchar NOT NULL,
    "event_ll_status" varchar NOT NULL,
    "event_ll_created_by" uuid NOT NULL,
    "event_ll_updated_by" uuid NOT NULL,
    "event_ll_created_date" timestamptz NOT NULL,
    "event_ll_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("event_ll_guid")
);

CREATE TABLE "public"."t_event_measure" (
    "event_mea_guid" uuid NOT NULL,
    "event_mea_event_guid" uuid NOT NULL,
    "event_mea_seq" integer NOT NULL,
    "event_mea_kpi_guid" uuid NOT NULL,
    "event_mea_kpi_unit_guid" uuid NOT NULL,
    "event_mea_kpi_value" numeric NOT NULL,
    "event_mea_description" varchar NOT NULL,
    "event_mea_status" varchar NOT NULL,
    "event_mea_created_by" uuid NOT NULL,
    "event_mea_updated_by" uuid NOT NULL,
    "event_mea_created_date" timestamptz NOT NULL,
    "event_mea_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("event_mea_guid")
);

CREATE TABLE "public"."t_event_member" (
    "event_member_guid" uuid NOT NULL,
    "event_member_event_guid" uuid NOT NULL,
    "event_member_event_role_guid" uuid NOT NULL,
    "event_member_team_guid" uuid NOT NULL,
    "event_member_member_guid" uuid NOT NULL,
    "event_member_status" varchar NOT NULL,
    "event_member_created_by" uuid NOT NULL,
    "event_member_updated_by" uuid NOT NULL,
    "event_member_created_date" timestamptz NOT NULL,
    "event_member_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("event_member_guid")
);

CREATE TABLE "public"."t_event_role" (
    "event_role_guid" uuid NOT NULL,
    "event_role_event_guid" uuid NOT NULL,
    "event_role_role_guid" uuid NOT NULL,
    "event_role_status" varchar NOT NULL,
    "event_role_created_by" uuid NOT NULL,
    "event_role_updated_by" uuid NOT NULL,
    "event_role_created_date" timestamptz NOT NULL,
    "event_role_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("event_role_guid")
);

CREATE TABLE "public"."t_event_task" (
    "event_task_guid" uuid NOT NULL,
    "event_task_event_guid" uuid NOT NULL,
    "event_task_stage_guid" uuid NOT NULL,
    "event_task_category_guid" uuid NOT NULL,
    "event_task_description" varchar NOT NULL,
    "event_task_owner_guid" uuid NOT NULL,
    "event_task_closed_by_member_guid" uuid NOT NULL,
    "event_task_status" varchar NOT NULL,
    "event_task_plan_start_date" timestamptz NOT NULL,
    "event_task_plan_end_date" timestamptz NOT NULL,
    "event_task_actual_start_date" timestamptz NOT NULL,
    "event_task_actual_end_date" timestamptz NOT NULL,
    PRIMARY KEY ("event_task_guid")
);

CREATE TABLE "public"."t_event_task_announce" (
    "event_task_annou_guid" uuid NOT NULL,
    "event_task_annou_event_guid" uuid NOT NULL,
    "event_task_annou_title" varchar NOT NULL,
    "event_task_annou_sub_title" varchar NOT NULL,
    "event_task_annou_description" varchar NOT NULL,
    "event_task_annou_status" varchar NOT NULL,
    "event_task_annou_created_date" timestamptz NOT NULL,
    "event_task_annou_updated_date" timestamptz NOT NULL,
    "event_task_annou_created_by_member_guid" uuid NOT NULL,
    "event_task_annou_updated_by_member_guid" uuid NOT NULL,
    PRIMARY KEY ("event_task_annou_guid")
);

CREATE TABLE "public"."t_event_task_announce_comment" (
    "event_task_annou_comment_guid" uuid NOT NULL,
    "event_task_annou_comment_announce_guid" uuid NOT NULL,
    "event_task_annou_comment_description" varchar NOT NULL,
    "event_task_annou_comment_status" varchar NOT NULL,
    "event_task_annou_comment_created_date" timestamptz NOT NULL,
    "event_task_annou_comment_updated_date" timestamptz NOT NULL,
    "event_task_annou_comment_created_by_member_guid" uuid NOT NULL,
    "event_task_annou_comment_updated_by_member_guid" uuid NOT NULL,
    PRIMARY KEY ("event_task_annou_comment_guid")
);

CREATE TABLE "public"."t_event_task_assign" (
    "event_task_assign_guid" uuid NOT NULL,
    "event_task_assign_task_guid" uuid NOT NULL,
    "event_task_assign_member_guid" uuid NOT NULL,
    "event_task_assign_status" varchar NOT NULL,
    "event_task_assign_created_date" timestamptz NOT NULL,
    "event_task_assign_updated_date" timestamptz NOT NULL,
    PRIMARY KEY ("event_task_assign_guid")
);

CREATE TABLE "public"."t_event_task_log" (
    "event_task_log_guid" uuid NOT NULL,
    "event_task_log_task_guid" uuid NOT NULL,
    "event_task_log_description" varchar NOT NULL,
    "event_task_log_status" varchar NOT NULL,
    "event_task_log_created_date" timestamptz NOT NULL,
    "event_task_log_updated_date" timestamptz NOT NULL,
    "event_task_log_created_by_member_guid" uuid NOT NULL,
    "event_task_log_updated_by_member_guid" uuid NOT NULL,
    PRIMARY KEY ("event_task_log_guid")
);
```
