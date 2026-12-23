<?php

namespace App\Http\Controllers\Administration;

use App\Data\Administration\UserFiltersData;
use App\Enums\RepositoryRole;
use App\Http\Controllers\Controller;
use App\Models\Repository;
use App\Models\User;
use App\Services\Roles\RoleAssignments;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exports the Users index as the account review CSV, with every Role each User holds.
 */
class AccountReviewExportController extends Controller
{
    /**
     * Stream the Users index as CSV, with its search and filters, so an Administrator can
     * file the six-month account review as evidence. Where the index lists only unusual
     * Roles, the CSV has a column for every Repository, active or not. The file starts with
     * a byte order mark so Excel reads it as UTF-8 and French accents survive.
     */
    public function __invoke(Request $request): StreamedResponse
    {
        $filters = UserFiltersData::fromRequest($request);

        return response()->streamDownload(function () use ($filters): void {
            $repositories = Repository::query()
                ->orderBy('datacite_repository_id')
                ->get(['id', 'datacite_repository_id']);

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
                ...$repositories->pluck('datacite_repository_id'),
            ]);

            $filters->query()->chunk(500, function (Collection $users) use ($output, $repositories): void {
                $assignments = RoleAssignments::of($users);

                foreach ($users as $user) {
                    $this->writeRow($output, [
                        ...$this->accountCells($user),
                        ...$repositories->map(fn (Repository $repository): string => $this->roleNames($assignments->rolesOn($repository, $user))),
                    ]);
                }
            });

            fclose($output);
        }, __('administration.account-review.filename', ['date' => now()->toDateString()]), [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return list<string>
     */
    private function accountCells(User $user): array
    {
        return [
            $user->name,
            $user->email,
            $this->yesNo($user->is_administrator),
            $this->yesNo(! $user->active),
            $user->last_signed_in_at?->format(DATE_ATOM) ?? '',
            $user->created_at->format(DATE_ATOM),
            $user->addedBy->name ?? '',
        ];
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

    /**
     * @param  list<RepositoryRole>  $roles
     */
    private function roleNames(array $roles): string
    {
        return implode(', ', array_map(
            fn (RepositoryRole $role): string => __("administration.account-review.roles.{$role->value}"),
            $roles,
        ));
    }
}
