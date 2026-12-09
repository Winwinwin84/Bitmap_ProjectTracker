<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    /** The statuses the UI offers; anything else would break the palettes and roll-ups. */
    public const STATUSES = [
        'Not Started',
        'In Progress',
        'Blocked / On Hold',
        'Pending Review',
        'Completed',
    ];

    public const PRIORITIES = ['Low', 'Medium', 'High', 'Critical'];

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'project_id',
        'phase_id',
        'parent_id',
        'title',
        'description',
        'start_date',
        'due_date',
        'duration_days',
        'status',
        'progress',
        'priority',
        'is_milestone',
        'milestone_label',
        'internal_notes',
        'source_ticket_id',
        'source_ticket_no',
    ];

    protected $casts = [
        'is_milestone' => 'boolean',
        'progress' => 'integer',
        'duration_days' => 'integer',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function phase(): BelongsTo
    {
        return $this->belongsTo(Phase::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'parent_id', 'id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Task::class, 'parent_id', 'id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class, 'task_id', 'id');
    }

    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'task_assignees', 'task_id', 'user_id');
    }

    public function assignedGroups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'task_groups', 'task_id', 'group_id');
    }

    /** Tasks this task depends on. */
    public function dependencies(): BelongsToMany
    {
        return $this->belongsToMany(Task::class, 'task_dependencies', 'task_id', 'depends_on_id');
    }

    /** Tasks that depend on this task. */
    public function dependents(): BelongsToMany
    {
        return $this->belongsToMany(Task::class, 'task_dependencies', 'depends_on_id', 'task_id');
    }

    public function attachments(): BelongsToMany
    {
        return $this->belongsToMany(Attachment::class, 'task_attachments', 'task_id', 'attachment_id');
    }
}
