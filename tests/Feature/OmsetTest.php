<?php

namespace Tests\Feature;

use App\Models\OmsetEntry;
use App\Models\OmsetTarget;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OmsetTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_omset_endpoints(): void
    {
        $entry = OmsetEntry::factory()->create();

        $this->get(route('omset.index'))->assertRedirect(route('login'));
        $this->post(route('omset.store'), ['date' => '2026-12-10', 'omset' => 100000])->assertRedirect(route('login'));
        $this->delete(route('omset.destroy', $entry))->assertRedirect(route('login'));
        $this->delete(route('omset.bulk-destroy'), ['mode' => 'range', 'range' => '30'])->assertRedirect(route('login'));
        $this->put(route('omset.targets.update'), ['daily_target' => 1000000])->assertRedirect(route('login'));
        $this->get(route('omset.export', ['start_date' => '2026-12-01', 'end_date' => '2026-12-10']))->assertRedirect(route('login'));
    }

    public function test_dashboard_filters_entries_by_range_and_excludes_future_dates_for_bounded_ranges(): void
    {
        $this->travelTo('2026-12-12 10:00:00');
        $user = User::factory()->create();

        $inWindow = OmsetEntry::factory()->create(['date' => '2026-12-10', 'omset' => 1500000]);
        $outOfWindow = OmsetEntry::factory()->create(['date' => '2026-11-01', 'omset' => 2000000]);
        $futureEntry = OmsetEntry::factory()->create(['date' => '2026-12-20', 'omset' => 500000]);

        $response = $this->actingAs($user)->get(route('omset.index', ['range' => '30']));

        $response->assertOk();
        $response->assertViewIs('omset.index');
        $response->assertViewHas('range', '30');
        $response->assertViewHas('entries', function ($entries) use ($inWindow, $outOfWindow, $futureEntry): bool {
            return $entries->contains($inWindow)
                && ! $entries->contains($outOfWindow)
                && ! $entries->contains($futureEntry);
        });
    }

    public function test_dashboard_shows_all_entries_for_all_range_and_falls_back_on_invalid_range(): void
    {
        $this->travelTo('2026-12-12 10:00:00');
        $user = User::factory()->create();

        OmsetEntry::factory()->create(['date' => '2026-01-15', 'omset' => 1000000]);
        OmsetEntry::factory()->create(['date' => '2026-12-20', 'omset' => 500000]);

        $this->actingAs($user)
            ->get(route('omset.index', ['range' => 'all']))
            ->assertOk()
            ->assertViewHas('range', 'all')
            ->assertViewHas('entries', fn ($entries): bool => $entries->count() === 2);

        $this->actingAs($user)
            ->get(route('omset.index', ['range' => 'invalid']))
            ->assertOk()
            ->assertViewHas('range', '30');
    }

    public function test_user_can_create_and_update_omset_entry_for_same_date(): void
    {
        $user = User::factory()->create();

        $createResponse = $this->actingAs($user)->post(route('omset.store'), [
            'date' => '2026-12-10',
            'omset' => 1500000.50,
            'range' => '90',
        ]);

        $createResponse->assertRedirect(route('omset.index', ['range' => '90']));
        $createResponse->assertSessionHas('success', 'Data omset baru berhasil disimpan.');
        $createdEntry = OmsetEntry::first();
        $this->assertNotNull($createdEntry);
        $this->assertSame('2026-12-10', $createdEntry->date->toDateString());
        $this->assertSame('1500000.50', $createdEntry->omset);

        $updateResponse = $this->actingAs($user)->post(route('omset.store'), [
            'date' => '2026-12-10',
            'omset' => 2750000,
            'range' => '90',
        ]);

        $updateResponse->assertRedirect(route('omset.index', ['range' => '90']));
        $updateResponse->assertSessionHas('success', 'Data omset pada tanggal tersebut berhasil diperbarui.');
        $this->assertDatabaseCount('omset_entries', 1);
        $this->assertSame('2750000.00', OmsetEntry::first()->omset);
    }

    public function test_store_omset_validation_uses_omset_error_bag(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('omset.index'))
            ->post(route('omset.store'), [
                'date' => '',
                'omset' => -10,
            ]);

        $response->assertRedirect(route('omset.index'));
        $response->assertSessionHasErrorsIn('omset', [
            'date' => 'Tanggal wajib diisi.',
            'omset' => 'Nominal omset tidak boleh bernilai negatif.',
        ]);
        $this->assertDatabaseCount('omset_entries', 0);
    }

    public function test_store_omset_rejects_values_exceeding_decimal_limit(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('omset.index'))
            ->post(route('omset.store'), [
                'date' => '2026-12-10',
                'omset' => 99999999999999,
            ]);

        $response->assertRedirect(route('omset.index'));
        $response->assertSessionHasErrorsIn('omset', [
            'omset' => 'Nominal omset melebihi batas maksimum penyimpanan.',
        ]);
    }

    public function test_user_can_delete_omset_entry_and_preserve_range(): void
    {
        $user = User::factory()->create();
        $entry = OmsetEntry::factory()->create(['date' => '2026-12-10', 'omset' => 500000]);

        $response = $this->actingAs($user)->delete(route('omset.destroy', $entry), [
            'range' => '7',
        ]);

        $response->assertRedirect(route('omset.index', ['range' => '7']));
        $response->assertSessionHas('success', 'Data omset berhasil dihapus.');
        $this->assertModelMissing($entry);
    }

    public function test_export_endpoint_returns_entries_beyond_default_chart_range(): void
    {
        $this->travelTo('2026-12-12 10:00:00');
        $user = User::factory()->create();

        OmsetEntry::factory()->create(['date' => '2026-09-01', 'omset' => 1000000]);
        OmsetEntry::factory()->create(['date' => '2026-09-15', 'omset' => 3000000]);
        OmsetEntry::factory()->create(['date' => '2026-12-10', 'omset' => 500000]);

        $response = $this->actingAs($user)->getJson(route('omset.export', [
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-30',
        ]));

        $response->assertOk();
        $response->assertJsonPath('summary.total', 4000000);
        $response->assertJsonPath('summary.average', 2000000);
        $response->assertJsonPath('summary.count', 2);
        $response->assertJsonPath('summary.peak_date', '2026-09-15');
        $response->assertJsonCount(2, 'entries');
    }

    public function test_export_endpoint_validates_date_order(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->getJson(route('omset.export', [
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-01',
        ]));

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['end_date']);
    }

    public function test_export_endpoint_supports_preset_ranges_and_all(): void
    {
        $this->travelTo('2026-12-12 10:00:00');
        $user = User::factory()->create();

        OmsetEntry::factory()->create(['date' => '2026-08-01', 'omset' => 1000000]);
        OmsetEntry::factory()->create(['date' => '2026-12-08', 'omset' => 2000000]);
        OmsetEntry::factory()->create(['date' => '2026-12-12', 'omset' => 3000000]);

        $sevenDayResponse = $this->actingAs($user)->getJson(route('omset.export', ['range' => '7']));
        $sevenDayResponse->assertOk();
        $sevenDayResponse->assertJsonCount(2, 'entries');
        $sevenDayResponse->assertJsonPath('summary.total', 5000000);

        $allResponse = $this->actingAs($user)->getJson(route('omset.export', ['range' => 'all']));
        $allResponse->assertOk();
        $allResponse->assertJsonCount(3, 'entries');
        $allResponse->assertJsonPath('summary.total', 6000000);
        $allResponse->assertJsonPath('start_date', '2026-08-01');
        $allResponse->assertJsonPath('end_date', '2026-12-12');
    }

    public function test_dashboard_calculates_previous_period_comparison(): void
    {
        $this->travelTo('2026-12-12 10:00:00');
        $user = User::factory()->create();

        // Previous 7-day window: 2026-11-29 to 2026-12-05 (total: 1,000,000)
        OmsetEntry::factory()->create(['date' => '2026-12-01', 'omset' => 1000000]);

        // Current 7-day window: 2026-12-06 to 2026-12-12 (total: 1,500,000)
        OmsetEntry::factory()->create(['date' => '2026-12-10', 'omset' => 1500000]);

        $response = $this->actingAs($user)->get(route('omset.index', ['range' => '7']));

        $response->assertOk();
        $response->assertViewHas('comparison', function (?array $comparison): bool {
            return $comparison !== null
                && $comparison['days'] === 7
                && $comparison['total']['direction'] === 'up'
                && $comparison['total']['percent'] === 50.0
                && $comparison['average']['direction'] === 'up'
                && $comparison['average']['percent'] === 50.0;
        });

        $this->actingAs($user)
            ->get(route('omset.index', ['range' => 'all']))
            ->assertOk()
            ->assertViewHas('comparison', null);
    }

    public function test_user_can_update_and_clear_daily_and_monthly_targets(): void
    {
        $this->travelTo('2026-12-12 10:00:00');
        $user = User::factory()->create();

        OmsetEntry::factory()->create(['date' => '2026-12-05', 'omset' => 1000000]);
        OmsetEntry::factory()->create(['date' => '2026-12-12', 'omset' => 1500000]);

        $updateResponse = $this->actingAs($user)->put(route('omset.targets.update'), [
            'daily_target' => 2000000,
            'monthly_target' => 5000000,
            'range' => '7',
        ]);

        $updateResponse->assertRedirect(route('omset.index', ['range' => '7']));
        $updateResponse->assertSessionHas('success', 'Target omset berhasil disimpan.');

        $target = OmsetTarget::first();
        $this->assertNotNull($target);
        $this->assertSame('2000000.00', $target->daily_target);
        $this->assertSame('5000000.00', $target->monthly_target);

        $this->actingAs($user)
            ->get(route('omset.index', ['range' => '7']))
            ->assertOk()
            ->assertViewHas('targetProgress', function (array $progress): bool {
                return $progress['daily']['actual'] === 1500000.0
                    && $progress['daily']['percent'] === 75.0
                    && $progress['daily']['remaining'] === 500000.0
                    && $progress['monthly']['actual'] === 2500000.0
                    && $progress['monthly']['percent'] === 50.0
                    && $progress['monthly']['remaining'] === 2500000.0;
            });

        $this->actingAs($user)->put(route('omset.targets.update'), [
            'daily_target' => '',
            'monthly_target' => '',
            'range' => '30',
        ])->assertRedirect(route('omset.index', ['range' => '30']));

        $target->refresh();
        $this->assertNull($target->daily_target);
        $this->assertNull($target->monthly_target);
    }

    public function test_update_targets_validation_uses_targets_error_bag(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('omset.index'))
            ->put(route('omset.targets.update'), [
                'daily_target' => -500,
                'monthly_target' => -1000,
            ]);

        $response->assertRedirect(route('omset.index'));
        $response->assertSessionHasErrorsIn('targets', [
            'daily_target' => 'Target harian tidak boleh negatif.',
            'monthly_target' => 'Target bulanan tidak boleh negatif.',
        ]);
    }

    public function test_user_can_bulk_delete_selected_omset_entries(): void
    {
        $user = User::factory()->create();
        $first = OmsetEntry::factory()->create(['date' => '2026-12-01']);
        $second = OmsetEntry::factory()->create(['date' => '2026-12-02']);
        $keep = OmsetEntry::factory()->create(['date' => '2026-12-03']);

        $response = $this->actingAs($user)->delete(route('omset.bulk-destroy'), [
            'mode' => 'selected',
            'range' => '30',
            'ids' => [$first->id, $second->id],
        ]);

        $response->assertRedirect(route('omset.index', ['range' => '30']));
        $response->assertSessionHas('success', '2 catatan omset berhasil dibersihkan.');
        $this->assertModelMissing($first);
        $this->assertModelMissing($second);
        $this->assertModelExists($keep);
    }

    public function test_user_can_bulk_clear_omset_entries_within_active_range(): void
    {
        $this->travelTo('2026-12-12 10:00:00');
        $user = User::factory()->create();

        $oldEntry = OmsetEntry::factory()->create(['date' => '2026-11-01']);
        $recentOne = OmsetEntry::factory()->create(['date' => '2026-12-10']);
        $recentTwo = OmsetEntry::factory()->create(['date' => '2026-12-12']);

        $response = $this->actingAs($user)->delete(route('omset.bulk-destroy'), [
            'mode' => 'range',
            'range' => '7',
        ]);

        $response->assertRedirect(route('omset.index', ['range' => '7']));
        $response->assertSessionHas('success', '2 catatan omset berhasil dibersihkan.');
        $this->assertModelExists($oldEntry);
        $this->assertModelMissing($recentOne);
        $this->assertModelMissing($recentTwo);
    }

    public function test_bulk_delete_requires_ids_when_mode_is_selected(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('omset.index'))
            ->delete(route('omset.bulk-destroy'), [
                'mode' => 'selected',
                'ids' => [],
            ]);

        $response->assertRedirect(route('omset.index'));
        $response->assertSessionHasErrorsIn('omsetBulk', [
            'ids' => 'Pilih minimal satu catatan omset yang ingin dihapus.',
        ]);
    }
}
