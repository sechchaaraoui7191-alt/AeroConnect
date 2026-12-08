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
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', static function (string $attribute, mixed $value, \Closure $fail): void {
                if (! $value instanceof UploadedFile || @getimagesize($value->getPathname()) === false) {
                    $fail('Choisissez une véritable image.');
                }
            }],
            'remove_image' => ['sometimes', 'boolean'],
        ];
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
            'remove_image.boolean' => 'Le choix de suppression de l’image est invalide.'];
    }
}
