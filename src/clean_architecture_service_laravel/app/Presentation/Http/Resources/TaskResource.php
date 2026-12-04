<?php

declare(strict_types=1);

namespace App\Presentation\Http\Resources;

use App\Application\Task\DTO\TaskData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * JSON shape of a task in the API.
 *
 * @property TaskData $resource
 */
class TaskResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'title' => $this->resource->title,
            'description' => $this->resource->description,
            'status' => $this->resource->status,
            'created_at' => $this->resource->createdAt,
            'completed_at' => $this->resource->completedAt,
        ];
    }
}
