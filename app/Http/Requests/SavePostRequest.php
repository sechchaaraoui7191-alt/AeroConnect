<?php

namespace App\Http\Requests;

use App\Models\Post;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class SavePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        $post = $this->route('post');

        return $this->user('web')?->can($post ? 'update' : 'create', $post ?? Post::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'kind' => ['required', Rule::in(['lost', 'found'])],
            'location' => ['required', 'string', 'max:180'],
            'occurred_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'status' => ['required', Rule::in(['open', 'resolved'])],
            'body' => ['required', 'string', 'max:5000'],
            'image' => $this->imageRules(),
            'images' => ['nullable', 'array', 'max:5', Rule::prohibitedIf(fn () => $this->hasFile('image'))],
            'images.*' => array_merge(['required'], array_slice($this->imageRules(), 1)),
            'remove_photos' => ['nullable', 'array', 'max:5'],
            'remove_photos.*' => ['integer', 'distinct', Rule::in(array_keys($this->route('post')?->photoPaths() ?? []))],
            'remove_image' => ['sometimes', 'boolean'],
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
            $existing = $this->route('post')?->photoPaths() ?? [];
            $removed = $this->boolean('remove_image') ? count($existing) : count($this->input('remove_photos', []) ?? []);
            $added = count($this->file('images', []) ?? []) + ($this->hasFile('image') ? 1 : 0);
            // A legacy single upload replaces the old photo; multiple uploads append to the gallery.
            $kept = $this->hasFile('image') ? 0 : count($existing) - $removed;
            if ($kept + $added > 5) {
                $validator->errors()->add('images', 'Un post peut contenir cinq photos au maximum. Retirez une photo avant d’en ajouter une autre.');
            }
        });
    }

    public function messages(): array
    {
        return ['title.required' => 'Indiquez le nom de l’objet.', 'kind.required' => 'Choisissez objet perdu ou trouvé.',
            'kind.in' => 'Choisissez objet perdu ou trouvé.', 'location.required' => 'Indiquez le lieu.',
            'location.string' => 'Le lieu doit être un texte.', 'location.max' => 'Le lieu ne doit pas dépasser 180 caractères.',
            'occurred_on.required' => 'Indiquez la date de perte ou de découverte.',
            'occurred_on.date_format' => 'Choisissez une date valide.', 'occurred_on.before_or_equal' => 'La date ne peut pas être dans le futur.',
            'status.required' => 'Choisissez un état.', 'status.in' => 'Choisissez en cours ou résolu.',
            'body.required' => 'Décrivez l’objet et les circonstances.', 'body.string' => 'La description doit être un texte.',
            'body.max' => 'Le post ne doit pas dépasser 5 000 caractères.', 'title.string' => 'Le titre doit être un texte.',
            'title.max' => 'Le titre ne doit pas dépasser 150 caractères.', 'image.image' => 'Choisissez une véritable image.',
            'image.mimes' => 'Formats acceptés : JPG, PNG et WebP.', 'image.uploaded' => 'L’envoi a échoué. Sélectionnez à nouveau votre image.',
            'remove_image.boolean' => 'Le choix de suppression de l’image est invalide.',
            'images.array' => 'Choisissez vos photos depuis le champ prévu.',
            'images.max' => 'Vous pouvez publier cinq photos au maximum.',
            'images.prohibited' => 'Utilisez un seul champ pour envoyer vos photos.',
            'images.*.image' => 'Chaque fichier doit être une image.',
            'images.*.mimes' => 'Formats acceptés : JPG, PNG et WebP.',
            'images.*.uploaded' => 'L’envoi d’une photo a échoué. Sélectionnez-la à nouveau.',
            'remove_photos.array' => 'La sélection des photos à retirer est invalide.',
            'remove_photos.*.in' => 'Une photo sélectionnée ne fait pas partie de ce post.',
            'remove_photos.*.integer' => 'La sélection des photos est invalide.',
            'remove_photos.*.distinct' => 'Une photo ne peut être retirée qu’une fois.',
        ];
    }
}
