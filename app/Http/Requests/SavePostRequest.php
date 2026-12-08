<?php

namespace App\Http\Requests;

use App\Models\Post;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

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
            'title' => ['nullable', 'string', 'max:150'],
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
        return ['body.required' => 'Écrivez quelques mots pour votre post.', 'body.string' => 'Le texte du post est invalide.',
            'body.max' => 'Le post ne doit pas dépasser 5 000 caractères.', 'title.string' => 'Le titre doit être un texte.',
            'title.max' => 'Le titre ne doit pas dépasser 150 caractères.', 'image.image' => 'Choisissez une véritable image.',
            'image.mimes' => 'Formats acceptés : JPG, PNG et WebP.', 'image.uploaded' => 'L’envoi a échoué. Sélectionnez à nouveau votre image.',
            'remove_image.boolean' => 'Le choix de suppression de l’image est invalide.'];
    }
}
