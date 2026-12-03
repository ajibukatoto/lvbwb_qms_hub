<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class QmsOverview extends BaseWidget
{
    protected ?string $heading = 'LVBWB QMS Performance Overview';

    protected ?string $description =
        'A summary of the institution Quality Management System activities.';

    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $documents = $this->countRecords('documents');

        $risks = $this->countRecords('risk_opportunities');

        $objectives = $this->countRecords('quality_objectives');

        $audits = $this->countRecords('internal_audits');

        $findings = $this->countRecords('audit_findings');

        $ncrs = $this->countRecords('nonconformities');

        $correctiveActions = $this->countRecords('corrective_actions');

        $backups = $this->countRecords('qms_backups');

        return [
            Stat::make('Controlled Documents', number_format($documents))
                ->description('Total registered documents')
                ->descriptionIcon('heroicon-m-document-text')
                ->color('primary')
                ->chart([2, 4, 3, 6, 5, 8, 7]),

            Stat::make('Risks & Opportunities', number_format($risks))
                ->description('Total registered risks and opportunities')
                ->descriptionIcon('heroicon-m-shield-exclamation')
                ->color('warning'),

            Stat::make('Quality Objectives', number_format($objectives))
                ->description('Registered quality objectives')
                ->descriptionIcon('heroicon-m-flag')
                ->color('info'),

            Stat::make('Internal Audits', number_format($audits))
                ->description('Total registered audits')
                ->descriptionIcon('heroicon-m-clipboard-document-check')
                ->color('success'),

            Stat::make('Audit Findings', number_format($findings))
                ->description('Total audit findings')
                ->descriptionIcon('heroicon-m-magnifying-glass')
                ->color('warning'),

            Stat::make('Nonconformities (NCR)', number_format($ncrs))
                ->description('Total registered nonconformities')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color('danger'),

            Stat::make('Corrective Actions', number_format($correctiveActions))
                ->description('Total corrective actions')
                ->descriptionIcon('heroicon-m-wrench-screwdriver')
                ->color('info'),

            Stat::make('Available Backups', number_format($backups))
                ->description('Registered backup records')
                ->descriptionIcon('heroicon-m-circle-stack')
                ->color('success'),
        ];
    }

    private function countRecords(string $table): int
    {
        if (!Schema::hasTable($table)) {
            return 0;
        }

        return DB::table($table)->count();
    }
}
