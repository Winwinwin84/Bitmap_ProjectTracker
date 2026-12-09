# Eloquent Models Package Contract

## Overview
The `app/Models` component defines the Eloquent ORM entity layer for **Bitmap Project Tracker**. It models industrial deployment lifecycles, hierarchical work breakdown structures, execution phases, team engineering groups, task discussions, and file attachments.

## Interface
- `App\Models\Project`:
  - `phases()`: HasMany `Phase`
  - `groups()`: HasMany `Group`
  - `tasks()`: HasMany `Task`
  - `comments()`: HasMany `Comment`
  - `attachments()`: HasMany `Attachment`
- `App\Models\Task`:
  - `project()`: BelongsTo `Project`
  - `phase()`: BelongsTo `Phase`
  - `parent()`: BelongsTo `Task` (nullable parent task)
  - `children()`: HasMany `Task` (hierarchical subtasks)
  - `comments()`: HasMany `Comment`
  - `assignees()`: BelongsToMany `User` (pivot `task_assignees`)
  - `assignedGroups()`: BelongsToMany `Group` (pivot `task_groups`)
  - `dependencies()` / `dependents()`: BelongsToMany `Task` (pivot `task_dependencies`)
  - `attachments()`: BelongsToMany `Attachment` (pivot `task_attachments`)
- `App\Models\Phase`:
  - `project()`: BelongsTo `Project`
  - `tasks()`: HasMany `Task`
- `App\Models\Group`:
  - `project()`: BelongsTo `Project`
- `App\Models\Comment`:
  - `project()`: BelongsTo `Project`
  - `task()`: BelongsTo `Task`
- `App\Models\Attachment`:
  - `project()`: BelongsTo `Project`

## Invariants
- All primary keys are string IDs (`$table->string('id')->primary()`), typically UUIDs or prefixed IDs (e.g. `task_1711000000_123`).
- Foreign key cascading deletion is enforced across all tables against `projects.id`.
- Task `status` values conform to: `'Not Started'`, `'In Progress'`, `'Blocked / On Hold'`, `'Pending Review'`, `'Completed'`.
- Task `priority` values conform to: `'Low'`, `'Medium'`, `'High'`, `'Critical'`.
- Task assignments, groups, dependencies and attachment links are pivot tables (`task_assignees`, `task_groups`, `task_dependencies`, `task_attachments`); assignees reference `users.id` (Staff Hub accounts).
- JSON-casted fields:
  - `Task::$casts`: `is_milestone` => `boolean`.
  - `Project::$casts`: `settings` => `array`.

## Side Effects
- Reads and writes application state via database connection configured by `DB_CONNECTION` (`pgsql` or `sqlite`).

## Verification
- Run: `php artisan test`
