<?php

namespace App\Support;

use App\Services\StorageQuotaService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;

class UploadStorage
{
    /**
     * Grava um arquivo enviado via upload.
     *
     * UploadedFile::store()/storeAs() abrem o arquivo por getRealPath(), mas
     * realpath() retorna false para temporarios de upload em C:\Windows\Temp
     * nesta stack (Apache/PHP no Windows), mesmo com o arquivo existindo e
     * is_uploaded_file() true. Abrir o stream pelo getPathname() evita isso.
     */
    public static function putFile(UploadedFile $file, string $directory, ?string $name = null, ?string $disk = null): ?string
    {
        self::verificarCota($directory);

        $stream = @fopen($file->getPathname(), 'r');
        if ($stream === false) {
            return null;
        }

        $path = trim($directory, '/').'/'.($name ?: $file->hashName());
        $stored = Storage::disk($disk)->put($path, $stream);
        if (is_resource($stream)) {
            fclose($stream);
        }

        if ($stored) {
            self::registrarUso($directory, (int) $file->getSize());
        }

        return $stored ? $path : null;
    }

    /**
     * Grava uma imagem com compressao: redimensiona para o lado maior
     * configurado (sem upscale), corrige orientacao EXIF, remove
     * metadados e converte para webp. Retorna o path com extensao .webp.
     */
    public static function putImage(
        UploadedFile $file,
        string $directory,
        ?string $name = null,
        ?string $disk = 'public',
        ?int $qualidade = null,
        ?int $maxDimensao = null,
    ): ?string {
        self::verificarCota($directory);

        $qualidade ??= (int) config('uploads.imagem.qualidade', 80);
        $maxDimensao ??= (int) config('uploads.imagem.max_dimensao', 1600);

        try {
            $imagem = (new ImageManager(new \Intervention\Image\Drivers\Gd\Driver()))
                ->decodePath($file->getPathname());
        } catch (\Throwable $e) {
            // Arquivo corrompido ou formato que o GD nao le — grava
            // o original sem processamento em vez de falhar o upload.
            Log::notice('UploadStorage: imagem ilegivel, gravando original', ['erro' => $e->getMessage()]);

            return self::putFile($file, $directory, $name, $disk);
        }

        $imagem->orient()->scaleDown($maxDimensao, $maxDimensao);

        $binario = (string) $imagem->encode(new WebpEncoder(quality: $qualidade, strip: true));

        $nomeBase = $name
            ? pathinfo($name, PATHINFO_FILENAME)
            : pathinfo($file->hashName(), PATHINFO_FILENAME);
        $path = trim($directory, '/').'/'.$nomeBase.'.webp';

        $stored = Storage::disk($disk)->put($path, $binario);

        if ($stored) {
            self::registrarUso($directory, strlen($binario));
        }

        return $stored ? $path : null;
    }

    /**
     * Contexto misto (imagem ou documento): imagens passam pelo
     * pipeline de compressao, demais formatos gravam como estao.
     */
    public static function putMixed(
        UploadedFile $file,
        string $directory,
        ?string $name = null,
        ?string $disk = 'public',
        ?int $qualidade = null,
    ): ?string {
        if (self::ehImagem($file)) {
            return self::putImage($file, $directory, $name, $disk, $qualidade);
        }

        return self::putFile($file, $directory, $name, $disk);
    }

    /** Exclui arquivo do storage abatendo o uso da cota do tenant. */
    public static function deleteFile(?string $path, ?string $disk = 'public'): void
    {
        if (! $path) {
            return;
        }

        $storage = Storage::disk($disk);

        if (! $storage->exists($path)) {
            return;
        }

        $bytes = (int) $storage->size($path);

        if ($storage->delete($path)) {
            self::abatimentoUso($path, $bytes);
        }
    }

    public static function ehImagem(UploadedFile $file): bool
    {
        return in_array(strtolower((string) $file->getClientOriginalExtension()), ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'], true)
            || str_starts_with((string) $file->getMimeType(), 'image/');
    }

    /**
     * Dono do arquivo: o tenant aparece no prefixo empresas/{id}/ do
     * diretorio; fora desse padrao, cai no contexto do request.
     */
    private static function empresaDoPath(string $pathOuDiretorio): ?int
    {
        if (preg_match('#(?:^|/)empresas/(\d+)(?:/|$)#', $pathOuDiretorio, $m)) {
            return (int) $m[1];
        }

        return app(EmpresaContext::class)->empresaId();
    }

    private static function verificarCota(string $directory): void
    {
        $empresaId = self::empresaDoPath($directory);

        if ($empresaId) {
            app(StorageQuotaService::class)->verificarDisponivel($empresaId);
        }
    }

    private static function registrarUso(string $directory, int $bytes): void
    {
        $empresaId = self::empresaDoPath($directory);

        if ($empresaId) {
            app(StorageQuotaService::class)->registrarUpload($empresaId, $bytes);
        }
    }

    private static function abatimentoUso(string $path, int $bytes): void
    {
        $empresaId = self::empresaDoPath($path);

        if ($empresaId) {
            app(StorageQuotaService::class)->registrarExclusao($empresaId, $bytes);
        }
    }
}
