<?php

namespace App\Filament\Resources\ManagementReviews\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ManagementReviewForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Management Review Details')
                    ->columns(2)
                    ->schema([
                        TextInput::make('review_reference')
                            ->label('Review Reference')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),

                        TextInput::make('title')
                            ->label('Review Title')
                            ->required()
                            ->maxLength(255),

                        DatePicker::make('meeting_date')
                            ->label('Meeting Date')
                            ->required(),

                        TextInput::make('start_time')
                            ->label('Start Time')
                            ->placeholder('e.g. 09:00'),

                        TextInput::make('end_time')
                            ->label('End Time')
                            ->placeholder('e.g. 12:00'),

                        TextInput::make('venue')
                            ->label('Venue')
                            ->maxLength(255),

                        TextInput::make('chairperson')
                            ->label('Chairperson')
                            ->required()
                            ->maxLength(255),

                        Select::make('status')
                            ->options([
                                'Planned' => 'Planned',
                                'In Progress' => 'In Progress',
                                'Completed' => 'Completed',
                                'Cancelled' => 'Cancelled',
                            ])
                            ->default('Planned')
                            ->required(),

                        Textarea::make('attendees')
                            ->label('Attendees')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),

                Section::make('Management Review Inputs')
                    ->columns(2)
                    ->schema([
                        Textarea::make('agenda')->rows(3),
                        Textarea::make('previous_actions_status')
                            ->label('Status of Previous Actions')
                            ->rows(3),

                        Textarea::make('changes_in_internal_external_issues')
                            ->label('Changes in Internal and External Issues')
                            ->rows(3),

                        Textarea::make('customer_satisfaction')
                            ->label('Customer Satisfaction and Feedback')
                            ->rows(3),

                        Textarea::make('quality_objectives_performance')
                            ->label('Quality Objectives Performance')
                            ->rows(3),

                        Textarea::make('process_performance')
                            ->label('Process Performance')
                            ->rows(3),

                        Textarea::make('nonconformities_corrective_actions')
                            ->label('Nonconformities and Corrective Actions')
                            ->rows(3),

                        Textarea::make('audit_results')
                            ->label('Audit Results')
                            ->rows(3),

                        Textarea::make('risks_opportunities')
                            ->label('Risks and Opportunities')
                            ->rows(3),

                        Textarea::make('resource_adequacy')
                            ->label('Adequacy of Resources')
                            ->rows(3),

                        Textarea::make('improvement_opportunities')
                            ->label('Opportunities for Improvement')
                            ->rows(3),
                    ]),

                Section::make('Management Review Outputs')
                    ->columns(2)
                    ->schema([
                        Textarea::make('decisions')
                            ->label('Decisions')
                            ->rows(3),

                        Textarea::make('resource_requirements')
                            ->label('Resource Requirements')
                            ->rows(3),

                        Textarea::make('improvement_decisions')
                            ->label('Improvement Decisions')
                            ->rows(3),

                        Textarea::make('qms_changes')
                            ->label('Required QMS Changes')
                            ->rows(3),

                        Textarea::make('overall_conclusion')
                            ->label('Overall Conclusion')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),

                Section::make('Preparation and Approval')
                    ->columns(2)
                    ->schema([
                        TextInput::make('prepared_by')
                            ->label('Prepared By')
                            ->maxLength(255),

                        TextInput::make('approved_by')
                            ->label('Approved By')
                            ->maxLength(255),

                        DatePicker::make('approval_date')
                            ->label('Approval Date'),

                        Textarea::make('remarks')
                            ->label('Additional Remarks')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
