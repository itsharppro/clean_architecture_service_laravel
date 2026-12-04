<?php

declare(strict_types=1);

namespace App\Presentation\Http\Requests\Task;

use App\Domain\Task\ValueObjects\TaskTitle;
use Illuminate\Foundation\Http\FormRequest;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:'.TaskTitle::MAX_LENGTH],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
