<?php

use App\Models\Family;
use App\Reports\ReportType;

beforeEach(function () {
    actingAsAdmin();
    $family = Family::factory()->withMembers(2)->create(['created_at' => now()->subMonths(3)]);
    Family::factory()->risk()->withMembers()->create(['created_at' => now()->subMonths(5)]);
    $this->postJson("/api/families/{$family->id}/attendance", [
        'date' => today()->toDateString(),
        'present' => $family->members->pluck('id')->take(2)->all(),
    ]);
});

it('generates every report as CSV', function (ReportType $type) {
    $response = $this->get('/api/reports?'.http_build_query([
        'type' => $type->value,
        'from' => now()->subMonths(3)->toDateString(),
        'to' => now()->toDateString(),
        'format' => 'csv',
    ]))->assertOk();

    $content = $response->streamedContent();
    expect($content)->toStartWith("\xEF\xBB\xBF")
        ->and($content)->toContain($type->title())
        ->and($response->headers->get('content-disposition'))->toContain('.csv');
})->with(ReportType::cases());

it('generates a PDF report', function () {
    $this->get('/api/reports?type=attendance_rate&format=pdf&from='.now()->subMonth()->toDateString().'&to='.now()->toDateString())
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

it('validates report parameters', function () {
    $this->getJson('/api/reports?type=foo&format=doc&from=2026-02-01&to=2026-01-01')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['type', 'format', 'to']);
});
