<?php

namespace App\Filament\Resources\Categories\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Forms\Components\Select; 
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Str;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
        ->components([
            Select::make('parent_id')
                ->label('Induk')
                ->relationship('parent', 'name')
                ->searchable()
                ->preload()
                ->placeholder('Tanpa induk'),
            TextInput::make('name')
                ->label('Nama')
                ->required()
                ->live(onBlur: true)
                ->afterStateUpdated(function (string $operation, Set $set, ?string $state) {
                    if ($operation === 'create') {
                        $set('slug', Str::slug($state ?? ''));
                    }
                }),
            TextInput::make('slug')
                ->required()
                ->unique(ignoreRecord: true),
            FileUpload::make('image')
                ->image()
                ->disk('public')
                ->directory('categories'),
        ]);
    }
}
