<?php

namespace App\Http\Requests;

use App\Models\Announcement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class SaveAnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $announcement = $this->route('announcement');

        return $this->user('web')?->can($announcement ? 'update' : 'create', $announcement ?? Announcement::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('status') === 'published' && ! $this->filled('published_at')) {
            $this->merge(['published_at' => now()->format('Y-m-d H:i:s')]);
        }
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'content' => [Rule::requiredIf(fn () => ! $this->hasFile('image') && (! $this->route('announcement')?->image_path || $this->boolean('remove_image'))), 'nullable', 'string', 'max:5000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', static function (string $attribute, mixed $value, \Closure $fail): void {
                if (! $value instanceof UploadedFile || @getimagesize($value->getPathname()) === false) {
                    $fail('Choisissez une véritable image.');
                }
            }],
            'remove_image' => ['sometimes', 'boolean'],
            'category' => ['required', Rule::in(['information', 'services', 'travaux'])],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'published_at' => ['nullable', 'required_if:status,published', 'date'],
            'expires_at' => ['nullable', 'date', $this->filled('published_at') ? 'after:published_at' : 'after:now'],
        ];
    }

    public function messages(): array
    {
        return [
            'content.required' => 'Ajoutez un texte ou une image à l’annonce.',
            'image.image' => 'Choisissez une véritable image.',
            'image.mimes' => 'Formats acceptés : JPG, PNG ou WebP.',
            'image.uploaded' => 'L’envoi de l’image a échoué. Sélectionnez à nouveau votre image.',
            'required' => 'Le champ :attribute est obligatoire.',
            'string' => 'Le champ :attribute doit être un texte.',
            'max' => 'Le champ :attribute ne doit pas dépasser :max caractères.',
            'in' => 'Choisissez une valeur proposée pour :attribute.',
            'date' => 'Saisissez une date valide pour :attribute.',
            'required_if' => 'Une date de publication est nécessaire.',
            'expires_at.after' => 'L’expiration doit être postérieure à la publication ou, sans date de publication, à maintenant.',
        ];
    }

    public function attributes(): array
    {
        return ['title' => 'titre', 'content' => 'contenu', 'category' => 'catégorie', 'status' => 'état', 'published_at' => 'publication', 'expires_at' => 'expiration'];
    }
}
