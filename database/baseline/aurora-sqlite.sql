-- Aurora SQLite baseline candidate. Schema only; not automatically loaded by Laravel.
-- Generated from the verified fresh schema, excluding the two retired tables and SQLite/Laravel metadata.

CREATE TABLE "account_asset_deletions" ("id" integer primary key autoincrement not null, "path" varchar not null, "created_at" datetime not null);

CREATE TABLE "aggregate_statistics_consents" ("user_id" integer not null, "consented_at" datetime not null, "first_bucket" integer not null, foreign key("user_id") references "users"("id") on delete cascade, primary key ("user_id"));

CREATE TABLE "assessment_questions" ("id" integer primary key autoincrement not null, "code" varchar not null, "questionnaire_type" varchar not null, "questionnaire_version" varchar not null, "locale" varchar not null default 'lt', "text" text not null, "answer_type" varchar not null, "options" text, "profile_dimension" varchar, "sort_order" integer not null default '0', "is_required" tinyint(1) not null default '0', "created_at" datetime, "updated_at" datetime, "text_key" varchar);

CREATE TABLE "badge_categories" ("id" integer primary key autoincrement not null, "key" varchar not null, "label" varchar not null, "active" tinyint(1) not null default '1', "created_at" datetime, "updated_at" datetime);

CREATE TABLE "badge_user" ("id" integer primary key autoincrement not null, "user_id" integer not null, "badge_id" integer not null, "awarded_at" datetime, "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade, foreign key("badge_id") references "badges"("id") on delete cascade);

CREATE TABLE "badges" ("id" integer primary key autoincrement not null, "key" varchar not null, "name" varchar not null, "description" text not null, "icon" varchar, "condition" text, "created_at" datetime, "updated_at" datetime, "badge_category_id" integer not null, "icon_path" varchar, "active" tinyint(1) not null default '1', foreign key("badge_category_id") references "badge_categories"("id") on delete cascade);

CREATE TABLE "bonus_contexts" ("id" integer primary key autoincrement not null, "key" varchar not null, "label" varchar not null, "description" text, "active" tinyint(1) not null default '1', "created_at" datetime, "updated_at" datetime);

CREATE TABLE "bonuses" ("id" integer primary key autoincrement not null, "key" varchar not null, "label" varchar not null, "type" varchar not null, "value" numeric not null, "active" tinyint(1) not null default ('1'), "created_at" datetime, "updated_at" datetime, "context" varchar not null default ('general'), "bonus_context_id" integer, "streak_days" integer);

CREATE TABLE "cache" ("key" varchar not null, "value" text not null, "expiration" integer not null, primary key ("key"));

CREATE TABLE "cache_locks" ("key" varchar not null, "owner" varchar not null, "expiration" integer not null, primary key ("key"));

CREATE TABLE "categories" ("id" integer primary key autoincrement not null, "name" varchar not null, "color" varchar, "max_points" integer not null default '100', "icon" varchar, "created_at" datetime, "updated_at" datetime, "order" integer not null default '0', "image" varchar);

CREATE TABLE "category_levels" ("id" integer primary key autoincrement not null, "user_id" integer not null, "category_id" integer not null, "level" integer not null default '1', "xp" integer not null default '0', "xp_next" integer not null default '100', "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade, foreign key("category_id") references "categories"("id") on delete cascade);

CREATE TABLE "coin_reward_settings" ("key" varchar not null, "coins" integer not null, "created_at" datetime, "updated_at" datetime, primary key ("key"));

CREATE TABLE "community_participants" ("user_id" integer not null, "joined_at" datetime not null, foreign key("user_id") references "users"("id") on delete cascade, primary key ("user_id"));

CREATE TABLE "failed_jobs" ("id" integer primary key autoincrement not null, "uuid" varchar not null, "connection" text not null, "queue" text not null, "payload" text not null, "exception" text not null, "failed_at" datetime not null default CURRENT_TIMESTAMP);

CREATE TABLE "focus_preferences" ("user_id" integer not null, "work_minutes" integer not null default '25', "short_minutes" integer not null default '5', "long_minutes" integer not null default '15', "round" integer not null default '0', "next_mode" varchar not null default 'work', "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade, primary key ("user_id"));

CREATE TABLE "focus_sessions" ("id" integer primary key autoincrement not null, "user_id" integer not null, "task_id" integer, "category_id" integer, "task_title" varchar, "mode" varchar not null, "status" varchar not null default 'running', "active_slot" integer default '1', "planned_seconds" integer not null, "elapsed_seconds" integer not null default '0', "running_since" integer, "started_epoch" integer not null, "finished_epoch" integer, "revision" integer not null default '0', "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade, foreign key("task_id") references "tasks"("id") on delete set null, foreign key("category_id") references "categories"("id") on delete set null);

CREATE TABLE "goal_priorities" ("id" integer primary key autoincrement not null, "name" varchar not null, "color" varchar, "order" integer not null default '0', "created_at" datetime, "updated_at" datetime);

CREATE TABLE "goal_statuses" ("id" integer primary key autoincrement not null, "name" varchar not null, "color" varchar, "created_at" datetime, "updated_at" datetime, "order" integer not null default '0');

CREATE TABLE "goal_types" ("id" integer primary key autoincrement not null, "name" varchar not null, "icon" varchar, "created_at" datetime, "updated_at" datetime, "order" integer not null default '0');

CREATE TABLE "goals" ("id" integer primary key autoincrement not null, "user_id" integer not null, "category_id" integer, "priority_id" integer, "status_id" integer, "type_id" integer, "title" varchar not null, "description" text, "deadline" date, "is_favorite" tinyint(1) not null default '0', "is_important" tinyint(1) not null default '0', "created_at" datetime, "updated_at" datetime, "color" varchar, "start_date" date, "end_date" date, "progress" integer default '0', "is_completed" tinyint(1) not null default '0', "visibility" varchar check ("visibility" in ('private', 'shared', 'public')) default 'private', "reminder_date" datetime, "tags" text, foreign key("user_id") references "users"("id") on delete cascade, foreign key("category_id") references "categories"("id") on delete set null, foreign key("priority_id") references "goal_priorities"("id") on delete set null, foreign key("status_id") references "goal_statuses"("id") on delete set null, foreign key("type_id") references "goal_types"("id") on delete set null);

CREATE TABLE "habit_completions" ("id" integer primary key autoincrement not null, "habit_id" integer not null, "period_start" date not null, "completed_at" datetime, "awarded_xp" integer not null, "category_id" integer, "created_at" datetime, "updated_at" datetime, "quantity_progress" integer not null default '0', foreign key("habit_id") references "habits"("id") on delete cascade, foreign key("category_id") references "categories"("id") on delete set null);

CREATE TABLE "habits" ("id" integer primary key autoincrement not null, "user_id" integer not null, "category_id" integer, "source_task_id" integer, "title" varchar not null, "description" text, "frequency" varchar not null, "weekdays" text, "timezone" varchar not null default ('Europe/Vilnius'), "starts_on" date not null, "ends_on" date, "points" integer not null default ('0'), "manual_points" integer, "priority_id" integer, "archived_at" datetime, "created_at" datetime, "updated_at" datetime, "goal_id" integer, "quantity_target" integer, "quantity_unit" varchar, "quantity_step" integer not null default '1', foreign key("priority_id") references task_priorities("id") on delete set null on update no action, foreign key("source_task_id") references tasks("id") on delete set null on update no action, foreign key("category_id") references categories("id") on delete set null on update no action, foreign key("user_id") references users("id") on delete cascade on update no action, foreign key("goal_id") references "goals"("id") on delete set null);

CREATE TABLE "interaction_buckets" ("id" integer primary key autoincrement not null, "user_id" integer not null, "section" varchar not null, "activity_date" date not null, "bucket" integer not null, foreign key("user_id") references "interaction_preferences"("user_id") on delete cascade);

CREATE TABLE "interaction_preferences" ("user_id" integer not null, foreign key("user_id") references "users"("id") on delete cascade, primary key ("user_id"));

CREATE TABLE "job_batches" ("id" varchar not null, "name" varchar not null, "total_jobs" integer not null, "pending_jobs" integer not null, "failed_jobs" integer not null, "failed_job_ids" text not null, "options" text, "cancelled_at" integer, "created_at" integer not null, "finished_at" integer, primary key ("id"));

CREATE TABLE "jobs" ("id" integer primary key autoincrement not null, "queue" varchar not null, "payload" text not null, "attempts" integer not null, "reserved_at" integer, "available_at" integer not null, "created_at" integer not null);

CREATE TABLE "languages" ("id" integer primary key autoincrement not null, "code" varchar not null, "name" varchar not null, "is_default" tinyint(1) not null default '0', "is_active" tinyint(1) not null default '1', "created_at" datetime, "updated_at" datetime);

CREATE TABLE "legal_document_versions" ("id" integer primary key autoincrement not null, "version" varchar not null, "locale" varchar not null, "terms_markdown" text not null, "privacy_markdown" text not null, "created_at" datetime not null);

CREATE TABLE "levels" ("id" integer primary key autoincrement not null, "level_from" integer not null, "level_to" integer, "xp_required" integer not null, "reward_coins" integer not null default '0', "translation_key" varchar not null, "created_at" datetime, "updated_at" datetime);

CREATE TABLE "mascot_character_defaults" ("character" varchar not null, "slot" varchar not null, "item_key" varchar not null, primary key ("character", "slot"));

CREATE TABLE "mascot_items" ("id" integer primary key autoincrement not null, "slot" varchar not null, "key" varchar not null, "translation_key" varchar not null, "layers" text not null, "color" varchar, "price" integer not null default '0', "active" tinyint(1) not null default '1', "sort_order" integer not null default '0', "created_at" datetime, "updated_at" datetime, "hair_base_color" varchar, "hair_colors" text, "compatibility" varchar not null default 'mixed');

CREATE TABLE "milestones" ("id" integer primary key autoincrement not null, "goal_id" integer not null, "title" varchar not null, "deadline" date, "order_index" integer not null default '0', "created_at" datetime, "updated_at" datetime, "progress" integer not null default '0', "is_completed" tinyint(1) not null default '0', foreign key("goal_id") references "goals"("id") on delete cascade);

CREATE TABLE "model_has_permissions" ("permission_id" integer not null, "model_type" varchar not null, "model_id" integer not null, foreign key("permission_id") references "permissions"("id") on delete cascade, primary key ("permission_id", "model_id", "model_type"));

CREATE TABLE "model_has_roles" ("role_id" integer not null, "model_type" varchar not null, "model_id" integer not null, foreign key("role_id") references "roles"("id") on delete cascade, primary key ("role_id", "model_id", "model_type"));

CREATE TABLE "notification_preferences" ("user_id" integer not null, "settings" text not null, "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade, primary key ("user_id"));

CREATE TABLE "notifications" ("id" varchar not null, "type" varchar not null, "notifiable_type" varchar not null, "notifiable_id" integer not null, "data" text not null, "read_at" datetime, "dismissed_at" datetime, "created_at" datetime, "updated_at" datetime, foreign key("notifiable_id") references "users"("id") on delete cascade, primary key ("id"));

CREATE TABLE "password_reset_tokens" ("email" varchar not null, "token" varchar not null, "created_at" datetime, primary key ("email"));

CREATE TABLE "permissions" ("id" integer primary key autoincrement not null, "name" varchar not null, "guard_name" varchar not null, "created_at" datetime, "updated_at" datetime);

CREATE TABLE "points_log" ("id" integer primary key autoincrement not null, "user_id" integer not null, "task_id" integer, "category_id" integer, "points" integer not null, "created_at" datetime, "updated_at" datetime, "amount" integer, "type" varchar, "milestone_id" integer, "goal_id" integer, "habit_completion_id" integer, foreign key("category_id") references categories("id") on delete set null on update no action, foreign key("task_id") references tasks("id") on delete set null on update no action, foreign key("user_id") references users("id") on delete cascade on update no action, foreign key("habit_completion_id") references "habit_completions"("id") on delete cascade);

CREATE TABLE "role_has_permissions" ("permission_id" integer not null, "role_id" integer not null, foreign key("permission_id") references "permissions"("id") on delete cascade, foreign key("role_id") references "roles"("id") on delete cascade, primary key ("permission_id", "role_id"));

CREATE TABLE "roles" ("id" integer primary key autoincrement not null, "name" varchar not null, "guard_name" varchar not null, "created_at" datetime, "updated_at" datetime);

CREATE TABLE "sessions" ("id" varchar not null, "user_id" integer, "ip_address" varchar, "user_agent" text, "payload" text not null, "last_activity" integer not null, primary key ("id"));

CREATE TABLE "task_priorities" ("id" integer primary key autoincrement not null, "name" varchar not null, "color" varchar, "order" integer not null default '0', "created_at" datetime, "updated_at" datetime);

CREATE TABLE "task_statuses" ("id" integer primary key autoincrement not null, "name" varchar not null, "color" varchar, "created_at" datetime, "updated_at" datetime, "order" integer not null default '0');

CREATE TABLE "task_types" ("id" integer primary key autoincrement not null, "name" varchar not null, "icon" varchar, "created_at" datetime, "updated_at" datetime, "order" integer not null default '0');

CREATE TABLE "tasks" ("id" integer primary key autoincrement not null, "milestone_id" integer, "category_id" integer, "status_id" integer, "type_id" integer, "priority_id" integer, "title" varchar not null, "description" text, "points" integer not null default ('0'), "completed_at" datetime, "is_favorite" tinyint(1) not null default ('0'), "is_important" tinyint(1) not null default ('0'), "created_at" datetime, "updated_at" datetime, "manual_points" integer, "user_id" integer, "goal_id" integer, "scheduled_on" date, "archived_at" datetime, "quantity_target" integer, "quantity_unit" varchar, "quantity_step" integer not null default '1', "quantity_progress" integer not null default '0', foreign key("priority_id") references task_priorities("id") on delete set null on update no action, foreign key("type_id") references task_types("id") on delete set null on update no action, foreign key("status_id") references task_statuses("id") on delete set null on update no action, foreign key("category_id") references categories("id") on delete set null on update no action, foreign key("milestone_id") references milestones("id") on delete cascade on update no action, foreign key("user_id") references "users"("id") on delete cascade, foreign key("goal_id") references "goals"("id") on delete cascade);

CREATE TABLE "translation_groups" ("id" integer primary key autoincrement not null, "name" varchar not null, "created_at" datetime, "updated_at" datetime, "key" varchar not null);

CREATE TABLE "translations" ("id" integer primary key autoincrement not null, "group" varchar, "key" varchar not null, "language_code" varchar not null, "value" text not null, "created_at" datetime, "updated_at" datetime);

CREATE TABLE "user_assessment_answers" ("id" integer primary key autoincrement not null, "user_assessment_id" integer not null, "assessment_question_id" integer not null, "value" text not null, "position" integer, "answered_at" datetime, "created_at" datetime, "updated_at" datetime, foreign key("user_assessment_id") references "user_assessments"("id") on delete cascade, foreign key("assessment_question_id") references "assessment_questions"("id") on delete restrict);

CREATE TABLE "user_assessments" ("id" integer primary key autoincrement not null, "user_id" integer not null, "type" varchar not null, "questionnaire_version" varchar not null, "locale" varchar not null default 'lt', "scoring_version" varchar, "profile_scores" text, "dominant_player_types" text, "recommended_preferences" text, "applied_preferences" text, "started_at" datetime, "completed_at" datetime, "applied_at" datetime, "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade);

CREATE TABLE "user_coin_awards" ("id" integer primary key autoincrement not null, "user_id" integer not null, "award_type" varchar not null, "awardable_id" integer not null, "coins" integer not null, "awarded_at" datetime not null, "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade);

CREATE TABLE "user_details" ("id" integer primary key autoincrement not null, "user_id" integer not null, "description" text, "hashtags" text, "created_at" datetime, "updated_at" datetime, "handle" varchar, "avatar" varchar, "cover" varchar, foreign key("user_id") references "users"("id") on delete cascade);

CREATE TABLE "user_game_details" ("id" integer primary key autoincrement not null, "user_id" integer not null, "level" integer not null default '1', "xp" integer not null default '0', "xp_next" integer not null default '100', "coins" integer not null default '0', "streak_current" integer not null default '0', "streak_best" integer not null default '0', "last_activity_date" date, "created_at" datetime, "updated_at" datetime, "max_level" integer not null default '1', foreign key("user_id") references "users"("id") on delete cascade);

CREATE TABLE "user_legal_confirmations" ("id" integer primary key autoincrement not null, "user_id" integer not null, "legal_document_version_id" integer not null, "is_preview" tinyint(1) not null, "confirmed_at" datetime not null, foreign key("user_id") references "users"("id") on delete cascade, foreign key("legal_document_version_id") references "legal_document_versions"("id") on delete restrict);

CREATE TABLE "user_mascot_items" ("id" integer primary key autoincrement not null, "user_id" integer not null, "mascot_item_id" integer not null, "price_paid" integer not null default '0', "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade, foreign key("mascot_item_id") references "mascot_items"("id") on delete restrict);

CREATE TABLE "user_mascots" ("id" integer primary key autoincrement not null, "user_id" integer not null, "selection" text not null, "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade);

CREATE TABLE "user_preferences" ("id" integer primary key autoincrement not null, "user_id" integer not null, "active_assessment_id" integer, "xp_mode" varchar, "gamification_level" varchar, "show_streak" tinyint(1), "priority_category_ids" text, "confirmed_at" datetime, "onboarding_completed_at" datetime, "created_at" datetime, "updated_at" datetime, "motivation_offer_seen_at" datetime, "motivation_remind_at" datetime, "player_type_override" varchar, foreign key("user_id") references "users"("id") on delete cascade, foreign key("active_assessment_id") references "user_assessments"("id") on delete set null);

CREATE TABLE "user_streaks" ("id" integer primary key autoincrement not null, "user_id" integer not null, "activity_date" date not null, "streak_day" integer not null, "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade);

CREATE TABLE "users" ("id" integer primary key autoincrement not null, "name" varchar not null, "email" varchar not null, "email_verified_at" datetime, "password" varchar not null, "remember_token" varchar, "created_at" datetime, "updated_at" datetime);

CREATE TABLE "weekly_reflections" ("id" integer primary key autoincrement not null, "user_id" integer not null, "week_start" date not null, "factors" text not null, "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade);

CREATE TABLE "xp_rules" ("id" integer primary key autoincrement not null, "key" varchar not null, "label" varchar not null, "xp" integer not null, "active" tinyint(1) not null default '1', "created_at" datetime, "updated_at" datetime);

CREATE UNIQUE INDEX "account_asset_deletions_path_unique" on "account_asset_deletions" ("path");

CREATE UNIQUE INDEX "assessment_answers_assessment_question_unique" on "user_assessment_answers" ("user_assessment_id", "assessment_question_id");

CREATE UNIQUE INDEX "assessment_questions_version_code_unique" on "assessment_questions" ("questionnaire_type", "questionnaire_version", "locale", "code");

CREATE UNIQUE INDEX "badge_categories_key_unique" on "badge_categories" ("key");

CREATE UNIQUE INDEX "badge_user_user_id_badge_id_unique" on "badge_user" ("user_id", "badge_id");

CREATE INDEX "badges_active_index" on "badges" ("active");

CREATE UNIQUE INDEX "badges_key_unique" on "badges" ("key");

CREATE UNIQUE INDEX "bonus_contexts_key_unique" on "bonus_contexts" ("key");

CREATE UNIQUE INDEX "bonuses_key_unique" on "bonuses" ("key");

CREATE UNIQUE INDEX "category_levels_user_id_category_id_unique" on "category_levels" ("user_id", "category_id");

CREATE INDEX "coin_awards_owner_date_idx" on "user_coin_awards" ("user_id", "awarded_at");

CREATE UNIQUE INDEX "failed_jobs_uuid_unique" on "failed_jobs" ("uuid");

CREATE UNIQUE INDEX "focus_sessions_user_id_active_slot_unique" on "focus_sessions" ("user_id", "active_slot");

CREATE INDEX "focus_sessions_user_id_mode_finished_epoch_index" on "focus_sessions" ("user_id", "mode", "finished_epoch");

CREATE INDEX "goals_owner_category_completed_idx" on "goals" ("user_id", "category_id", "is_completed");

CREATE INDEX "habit_completions_date_habit_idx" on "habit_completions" ("completed_at", "habit_id");

CREATE INDEX "habit_completions_habit_date_idx" on "habit_completions" ("habit_id", "completed_at");

CREATE UNIQUE INDEX "habit_completions_habit_id_period_start_unique" on "habit_completions" ("habit_id", "period_start");

CREATE INDEX "habits_goal_id_index" on "habits" ("goal_id");

CREATE INDEX "habits_owner_archive_category_idx" on "habits" ("user_id", "archived_at", "category_id");

CREATE UNIQUE INDEX "habits_source_task_id_unique" on "habits" ("source_task_id");

CREATE INDEX "interaction_buckets_activity_date_index" on "interaction_buckets" ("activity_date");

CREATE INDEX "interaction_buckets_user_id_activity_date_index" on "interaction_buckets" ("user_id", "activity_date");

CREATE UNIQUE INDEX "interaction_window_unique" on "interaction_buckets" ("user_id", "section", "bucket");

CREATE INDEX "jobs_queue_index" on "jobs" ("queue");

CREATE UNIQUE INDEX "languages_code_unique" on "languages" ("code");

CREATE UNIQUE INDEX "legal_document_versions_version_unique" on "legal_document_versions" ("version");

CREATE UNIQUE INDEX "levels_level_from_level_to_unique" on "levels" ("level_from", "level_to");

CREATE INDEX "mascot_items_compatibility_index" on "mascot_items" ("compatibility");

CREATE UNIQUE INDEX "mascot_items_slot_key_unique" on "mascot_items" ("slot", "key");

CREATE INDEX "milestones_goal_idx" on "milestones" ("goal_id");

CREATE INDEX "model_has_permissions_model_id_model_type_index" on "model_has_permissions" ("model_id", "model_type");

CREATE INDEX "model_has_roles_model_id_model_type_index" on "model_has_roles" ("model_id", "model_type");

CREATE INDEX "notifications_inbox_index" on "notifications" ("notifiable_type", "notifiable_id", "dismissed_at", "read_at");

CREATE UNIQUE INDEX "permissions_name_guard_name_unique" on "permissions" ("name", "guard_name");

CREATE INDEX "points_log_admin_activity_idx" on "points_log" ("type", "created_at", "user_id");

CREATE INDEX "points_log_goal_type_idx" on "points_log" ("goal_id", "type");

CREATE UNIQUE INDEX "points_log_habit_completion_id_unique" on "points_log" ("habit_completion_id");

CREATE INDEX "points_log_milestone_type_idx" on "points_log" ("milestone_id", "type");

CREATE INDEX "points_log_owner_category_idx" on "points_log" ("user_id", "category_id");

CREATE INDEX "points_log_owner_date_idx" on "points_log" ("user_id", "created_at");

CREATE INDEX "points_log_task_type_idx" on "points_log" ("task_id", "type");

CREATE UNIQUE INDEX "roles_name_guard_name_unique" on "roles" ("name", "guard_name");

CREATE INDEX "sessions_last_activity_index" on "sessions" ("last_activity");

CREATE INDEX "sessions_user_id_index" on "sessions" ("user_id");

CREATE INDEX "tasks_goal_milestone_idx" on "tasks" ("goal_id", "milestone_id");

CREATE INDEX "tasks_milestone_idx" on "tasks" ("milestone_id");

CREATE INDEX "tasks_owner_archive_schedule_idx" on "tasks" ("user_id", "archived_at", "scheduled_on");

CREATE INDEX "tasks_owner_completed_idx" on "tasks" ("user_id", "completed_at");

CREATE INDEX "tasks_scheduled_on_index" on "tasks" ("scheduled_on");

CREATE UNIQUE INDEX "translation_groups_key_unique" on "translation_groups" ("key");

CREATE UNIQUE INDEX "translation_groups_name_unique" on "translation_groups" ("name");

CREATE INDEX "translations_language_code_index" on "translations" ("language_code");

CREATE UNIQUE INDEX "translations_unique" on "translations" ("group", "key", "language_code");

CREATE INDEX "user_assessments_history_index" on "user_assessments" ("user_id", "type", "completed_at");

CREATE UNIQUE INDEX "user_coin_awards_user_id_award_type_awardable_id_unique" on "user_coin_awards" ("user_id", "award_type", "awardable_id");

CREATE UNIQUE INDEX "user_details_handle_unique" on "user_details" ("handle");

CREATE UNIQUE INDEX "user_details_user_id_unique" on "user_details" ("user_id");

CREATE UNIQUE INDEX "user_game_details_user_id_unique" on "user_game_details" ("user_id");

CREATE UNIQUE INDEX "user_legal_confirmations_user_id_legal_document_version_id_unique" on "user_legal_confirmations" ("user_id", "legal_document_version_id");

CREATE UNIQUE INDEX "user_mascot_items_user_id_mascot_item_id_unique" on "user_mascot_items" ("user_id", "mascot_item_id");

CREATE UNIQUE INDEX "user_mascots_user_id_unique" on "user_mascots" ("user_id");

CREATE UNIQUE INDEX "user_preferences_user_id_unique" on "user_preferences" ("user_id");

CREATE UNIQUE INDEX "user_streaks_user_id_activity_date_unique" on "user_streaks" ("user_id", "activity_date");

CREATE UNIQUE INDEX "users_email_unique" on "users" ("email");

CREATE UNIQUE INDEX "weekly_reflections_user_id_week_start_unique" on "weekly_reflections" ("user_id", "week_start");

CREATE UNIQUE INDEX "xp_rules_key_unique" on "xp_rules" ("key");
