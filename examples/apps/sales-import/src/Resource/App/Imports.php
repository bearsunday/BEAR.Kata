<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\FileUpload\ErrorFileUpload;
use Koriym\FileUpload\FileUpload;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\SalesImport\Entity\Import;
use MyVendor\SalesImport\Factory\ImportFactory;
use MyVendor\SalesImport\Import\SalesFile;
use MyVendor\SalesImport\Import\SalesFileInterface;
use MyVendor\SalesImport\Query\ImportCommandInterface;
use MyVendor\SalesImport\Query\ImportFileCommandInterface;
use MyVendor\SalesImport\Query\ImportQueryInterface;
use MyVendor\SalesImport\Service\ClockInterface;
use MyVendor\SalesImport\Service\IdGeneratorInterface;
use Ray\AuraSqlModule\Annotation\Transactional;
use Ray\AuraSqlModule\Pagerfanta\Page;
use Ray\InputQuery\Attribute\InputFile;

use function array_map;
use function assert;
use function ceil;
use function count;
use function file_get_contents;
use function max;
use function min;

use const UPLOAD_ERR_FORM_SIZE;
use const UPLOAD_ERR_INI_SIZE;
use const UPLOAD_ERR_NO_FILE;

#[Alps('ImportList')]
class Imports extends ResourceObject
{
    private const int PER_PAGE = 20;
    private const array CSV_EXTENSIONS = ['csv', 'CSV', 'Csv'];
    public const string NO_FILE = 'noFile';
    public const string NOT_CSV = 'notCsv';

    public function __construct(
        private readonly ImportQueryInterface $import,
        private readonly ImportCommandInterface $importCmd,
        private readonly ImportFileCommandInterface $importFileCmd,
        private readonly ImportFactory $importFactory,
        private readonly IdGeneratorInterface $idGenerator,
        private readonly SalesFileInterface $salesFile,
        private readonly ClockInterface $clock,
    ) {
    }

    #[Alps('goImportList')]
    #[Link(rel: 'goImportList', href: 'app://self/imports{?page}')]
    #[Link(rel: 'goImport', href: 'app://self/import{?importId}')]
    #[Link(rel: 'doUploadSales', href: 'app://self/imports', method: 'post')]
    #[Link(rel: 'goMonthList', href: 'app://self/months')]
    #[JsonSchema('importList.json')]
    public function onGet(int $page = 1): static
    {
        $pages = $this->import->list(self::PER_PAGE);
        $lastPage = max(1, (int) ceil(count($pages) / self::PER_PAGE));
        $page = min(max(1, $page), $lastPage);
        $importPage = $pages[$page];
        assert($importPage instanceof Page);
        /** @var list<array<string, mixed>> $rows */
        $rows = $importPage->data;
        $this->body = [
            'page' => $page,
            'lastPage' => $lastPage,
            'imports' => array_map(static fn (Import $import): array => [
                'importId' => $import->importId,
                'fileName' => $import->fileName,
                'uploadedAt' => $import->uploadedAt,
                'importStatus' => $import->importStatus->value,
                'importedCount' => $import->importedCount,
                'duplicateCount' => $import->duplicateCount,
                'failedCount' => $import->failedCount,
            ], $this->importFactory->fromRows($rows)),
        ];

        return $this;
    }

    /** Keeps the file with a waiting import; the import runs later, from the command line. */
    #[Alps('doUploadSales')]
    #[Transactional]
    #[JsonSchema(schema: 'importRef.json')]
    public function onPost(
        #[InputFile(maxSize: SalesFile::MAX_BYTES, allowedExtensions: self::CSV_EXTENSIONS)]
        FileUpload|ErrorFileUpload $salesFile,
    ): static {
        if ($salesFile instanceof ErrorFileUpload) {
            return $this->refused($this->uploadProblem($salesFile));
        }

        $text = $this->salesFile->toUtf8((string) file_get_contents($salesFile->tmpName));
        $problem = $this->salesFile->problem($text);
        if ($problem !== null) {
            return $this->refused($problem);
        }

        $importId = $this->idGenerator->next();
        $this->importCmd->add($importId, $salesFile->name, $this->clock->now());
        $this->importFileCmd->add($importId, $text);
        $this->code = Code::CREATED;
        $this->headers[ResponseHeader::LOCATION] = '/import?importId=' . $importId;
        $this->body = ['importId' => $importId];

        return $this;
    }

    private function uploadProblem(ErrorFileUpload $upload): string
    {
        return match (true) {
            $upload->error === UPLOAD_ERR_NO_FILE => self::NO_FILE,
            $upload->error === UPLOAD_ERR_INI_SIZE, $upload->error === UPLOAD_ERR_FORM_SIZE, $upload->size > SalesFile::MAX_BYTES => SalesFile::TOO_LARGE,
            default => self::NOT_CSV,
        };
    }

    /** @param string $reason noFile, notCsv, empty, badHeader or tooLarge */
    private function refused(string $reason): static
    {
        $this->code = Code::BAD_REQUEST;
        $this->body = ['message' => 'The file is not accepted', 'reason' => $reason];

        return $this;
    }
}
