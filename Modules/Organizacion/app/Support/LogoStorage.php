<?php

namespace Modules\Organizacion\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class LogoStorage
{
    public const RULES = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'];

    public const MESSAGES = [
        'logo.image' => 'Selecciona una imagen válida.',
        'logo.mimes' => 'Usa un archivo JPG, PNG o WebP.',
        'logo.max' => 'El logotipo puede pesar hasta 2 MB.',
        'logo.dimensions' => 'El logotipo puede medir hasta 4096 × 4096 píxeles.',
        'logo.uploaded' => 'No se pudo cargar el logotipo. Verifica el tamaño del archivo.',
    ];

    public function save(Model $record, array $data, string $directory): void
    {
        $upload = $data['logo'] ?? null;
        unset($data['logo']);

        if (! $upload instanceof UploadedFile) {
            $record->fill($data)->save();

            return;
        }

        $path = $upload->store($directory, 'local');

        if ($path === false) {
            throw ValidationException::withMessages(['logo' => 'No se pudo guardar el logotipo. Inténtalo de nuevo.']);
        }

        try {
            $previous = $record->getConnection()->transaction(function () use ($record, $data, $path): ?string {
                $target = $record->exists ? $record->newQuery()->lockForUpdate()->findOrFail($record->getKey()) : $record;
                $previous = $target->getAttribute('logo');

                $target->fill([...$data, 'logo' => $path])->save();

                return $previous;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        if ($previous !== null) {
            $record->getConnection()->afterCommit(fn () => Storage::disk('local')->delete($previous));
        }
    }

    public function response(?string $path): StreamedResponse
    {
        $disk = Storage::disk('local');

        abort_unless($path !== null && $disk->exists($path), 404);

        return $disk->response($path, headers: [
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
