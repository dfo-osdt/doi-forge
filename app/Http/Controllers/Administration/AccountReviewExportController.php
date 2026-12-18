<?php

namespace App\Http\Controllers\Administration;

use App\Data\Administration\UserFiltersData;
use App\Data\Administration\UserSummaryData;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exports the Users index as the account review CSV (AC-02).
 */
class AccountReviewExportController extends Controller
{
    /**
     * Stream the Users index as CSV, with its search and filters, so an Administrator can
     * file the six-month account review as evidence (design.md §11.5, AC-02). The file
     * starts with a byte order mark so Excel reads it as UTF-8 and French accents survive.
     */
    public function __invoke(Request $request): StreamedResponse
    {
        $filters = UserFiltersData::fromRequest($request);

        return response()->streamDownload(function () use ($filters): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\u{FEFF}");

            $this->writeRow($output, [
                __('administration.account-review.name'),
                __('administration.account-review.email'),
                __('administration.account-review.administrator'),
                __('administration.account-review.deactivated'),
                __('administration.account-review.last-signed-in'),
                __('administration.account-review.added'),
                __('administration.account-review.added-by'),
            ]);

            $filters->query()->lazy(500)->each(function (User $user) use ($output): void {
                $row = UserSummaryData::fromModel($user);

                $this->writeRow($output, [
                    $row->name,
                    $row->email,
                    $this->yesNo($row->isAdministrator),
                    $this->yesNo(! $row->active),
                    $row->lastSignedInAt?->format(DATE_ATOM) ?? '',
                    $row->createdAt->format(DATE_ATOM),
                    $row->addedByName ?? '',
                ]);
            });

            fclose($output);
        }, __('administration.account-review.filename', ['date' => now()->toDateString()]), [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Write one CSV row. A cell that a spreadsheet would run as a formula is prefixed with
     * an apostrophe, so a name from the directory can't run in the reviewer's spreadsheet.
     *
     * @param  resource  $output
     * @param  list<string>  $cells
     */
    private function writeRow($output, array $cells): void
    {
        $safeCells = array_map(
            fn (string $cell): string => preg_match('/^[=+\-@\t\r]/', $cell) === 1 ? "'{$cell}" : $cell,
            $cells,
        );

        fputcsv($output, $safeCells, ',', '"', '');
    }

    private function yesNo(bool $value): string
    {
        return $value ? __('administration.account-review.yes') : __('administration.account-review.no');
    }
}
