<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Розширення документів, які можна прикріпити до блоку. Файл зберігається саме з таким розширенням, а не з
 * угаданим за вмістом: docx/xlsx PHP часто розпізнає як application/zip.
 */
enum DocumentExtension: string
{
    case Pdf = 'pdf';

    case Doc = 'doc';

    case Docx = 'docx';

    case Xls = 'xls';

    case Xlsx = 'xlsx';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Фактичні MIME-типи цих документів за вмістом (finfo): pdf, doc/xls (зокрема контейнер CDFV2), docx/xlsx
     * (application/zip — так часто розпізнаються справжні docx/xlsx). HTML, SVG і PHP сюди не входять.
     *
     * @return list<string>
     */
    public static function mimeTypes(): array
    {
        return [
            'application/pdf',
            'application/msword',
            'application/vnd.ms-excel',
            'application/vnd.ms-office',
            'application/CDFV2',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/zip',
        ];
    }
}
