<?php

namespace App\Http\Requests;

use App\Models\Announcement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class SaveAnnouncementRequest extends FormRequest
{
    protected function getRedirectUrl(): string
    {
        $announcement = $this->route('announcement');

        return $announcement
            ? route('admin.announcements.edit', $announcement)
            : route('admin.announcements.create');
    }

    public function authorize(): bool
    {
        $announcement = $this->route('announcement');

        return $this->user('web')?->can($announcement ? 'update' : 'create', $announcement ?? Announcement::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $announcement = $this->route('announcement');
        $date = null;
        if ($this->input('status') === 'published') {
            $date = $announcement?->status === 'published' && $announcement->published_at?->isPast()
                ? $announcement->published_at : now();
        }
        $this->merge(['published_at' => $date?->format('Y-m-d H:i:s')]);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'content' => [Rule::requiredIf(function (): bool {
                if ($this->hasFile('image') || $this->hasFile('images')) {
                    return false;
                }
                $existing = $this->route('announcement')?->photoPaths() ?? [];
                $removed = $this->input('remove_photos', []);

                return $this->boolean('remove_image') || count($existing) <= (is_array($removed) ? count($removed) : 0);
            }), 'nullable', 'string', 'max:5000'],
            'image' => $this->imageRules(),
            'images' => ['nullable', 'array', 'max:5', Rule::prohibitedIf(fn () => $this->hasFile('image'))],
            'images.*' => array_merge(['required'], array_slice($this->imageRules(), 1)),
            'remove_photos' => ['nullable', 'array', 'max:5'],
            'remove_photos.*' => ['integer', 'distinct', Rule::in(array_keys($this->route('announcement')?->photoPaths() ?? []))],
            'remove_image' => ['sometimes', 'boolean'],
            'category' => ['required', Rule::in(['information', 'services', 'travaux'])],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'published_at' => ['nullable', 'required_if:status,published', 'date'],
            'expires_at' => ['nullable', 'date', $this->filled('published_at') ? 'after:published_at' : 'after:now'],
        ];
    }

    private function imageRules(): array
    {
        return ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', static function (string $attribute, mixed $value, \Closure $fail): void {
            if (! $value instanceof UploadedFile || @getimagesize($value->getPathname()) === false) {
                $fail('Choisissez une véritable image.');
            }
        }];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $existing = $this->route('announcement')?->photoPaths() ?? [];
            $removed = $this->boolean('remove_image') ? count($existing) : count($this->input('remove_photos', []) ?? []);
            $added = count($this->file('images', []) ?? []) + ($this->hasFile('image') ? 1 : 0);
                                                                                                     
            $kept = $this->hasFile('image') ? 0 : count($existing) - $removed;
            if ($kept + $added === 0 && ! $this->filled('content')) {
                $validator->errors()->add('content', 'Ajoutez un texte ou une image à l’annonce.');
            }
            if ($kept + $added > 5) {
                $validator->errors()->add('images', 'Une annonce peut contenir cinq photos au maximum. Retirez une photo avant d’en ajouter une autre.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'images.max' => 'Une annonce peut contenir cinq photos au maximum.',
            'images.array' => 'Choisissez vos photos depuis le champ prévu.',
            'images.prohibited' => 'Utilisez un seul champ pour envoyer vos photos.',
            'images.*.required' => 'Sélectionnez une image valide.',
            'images.*.image' => 'Chaque fichier doit être une véritable image.',
            'images.*.mimes' => 'Formats acceptés : JPG, PNG ou WebP.',
            'images.*.uploaded' => 'L’envoi d’une photo a échoué. Sélectionnez-la à nouveau.',
            'remove_photos.*.in' => 'La photo à retirer ne fait pas partie de cette annonce.',
            'remove_photos.*.distinct' => 'Une photo ne peut être retirée qu’une fois.',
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
