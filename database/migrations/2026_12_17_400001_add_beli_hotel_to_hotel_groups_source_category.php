<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddBeliHotelToHotelGroupsSourceCategory extends Migration
{
    protected function getSheetMaps(): array
    {
        return [
            'JUN 2026' => ['keep' => null, 'del' => [], 'rows' => [
                115 => 'BANG HERY', 116 => 'BANG HERY', 117 => 'BANG HERY',
                118 => 'PAK CANDRA', 119 => 'SYAFIUDIN BELI',
            ]],
            'JULI 2026' => ['keep' => null, 'del' => [276], 'rows' => [
                263 => 'BU INDAH AL AZIZ/+62 857-8693-3390', 264 => 'BANG HERY',
                265 => 'BU INDAH AL AZIZ/+62 857-8693-3390', 266 => 'BU INDAH AL AZIZ/+62 857-8693-3390',
                267 => 'CHAIRUNISA BELI HOTEL', 268 => 'DHARMAWISATA/081130787566',
                269 => 'BU INDAH AL AZIZ/+62 857-8693-3390', 270 => 'BU INDAH AL AZIZ/+62 857-8693-3390',
                271 => 'CHAIRUNISA BELI HOTEL', 272 => 'BANG HERY',
            ]],
            'AGUSTUS 2026' => ['keep' => null, 'del' => [], 'rows' => [
                191 => 'DHARMAWISATA', 192 => 'AHLAL', 193 => 'AHLAL',
                194 => 'PAK ADJI BELI HOTEL/0816878254', 195 => 'BANG HERY',
                196 => 'PAK ILHAM BELI HOTEL', 197 => 'BANG HERY BELI HOTEL',
                198 => 'SYAIFUDIN', 199 => 'SYAIFUDIN',
            ]],
            'SEPTEMBER 2026' => ['keep' => 'Tanpa handling / madinah dulu', 'del' => [], 'rows' => [
                182 => 'BU INDAH', 183 => 'BU INDAH', 184 => 'BU INDAH', 185 => 'BU INDAH',
                186 => 'BU IRA YASSIRLANA', 187 => 'PAK HAR BELI HOTEL', 188 => 'PAK EKO FATKHUR',
                189 => 'BU IRA YASSIRLANA', 190 => 'PAK EKO FATKHUR', 191 => 'AURA UMROH',
                192 => 'BU INDAH BELI HOTEL', 193 => 'BU INDAH BELI HOTEL',
                194 => 'BU INDAH BELI HOTEL', 195 => 'BU INDAH BELI HOTEL',
            ]],
            'OKTOBER 26' => ['keep' => null, 'del' => [], 'rows' => [
                194 => 'BELI HOTEL AN NAWAL', 195 => 'BELI HOTEL AN NAWAL',
                196 => 'SYAFIUDIN BELI HOTEL', 197 => 'SYAFIUDIN BELI HOTEL',
                198 => 'JAZIRA WISATA BU TIA', 199 => 'JAZIRA WISATA BU TIA',
                200 => 'SISMAWARDI NIRFALAH', 201 => 'BANG HERY ELQUBA',
                202 => 'SISMAWARDI NIRFALAH', 203 => 'BANG HERY ELQUBA',
                204 => 'BU INDAH AL AZIZ WISATA', 205 => 'BU INDAH AL AZIZ WISATA',
                206 => 'BU INDAH AL AZIZ WISATA', 207 => 'BU INDAH AL AZIZ WISATA',
                208 => 'PAK HAR SOLO', 209 => 'LANTABUR AMANAH', 210 => 'BU INDAH AL AZIZ WISATA',
            ]],
            'NOV 2026' => ['keep' => null, 'del' => [], 'rows' => [
                206 => 'BUNDA LILI AURA UMROH', 207 => 'PAK HAR SOLO', 208 => 'MUCHLIS/LANTABUR',
                209 => 'BUNDA LILI AURA UMROH', 210 => 'PAK HAR SOLO', 211 => 'BU INDAH AL AZIZ',
                212 => 'NAWAL', 213 => 'BUNDA LILI AURA UMROH', 214 => 'BU IRA YASIRLANA', 215 => 'GUS AHLAL',
            ]],
            'DES 2026' => ['keep' => null, 'del' => [], 'rows' => [
                206 => 'BU INDAH AL AZIZ', 207 => 'NURFALAH TRAVEL', 208 => 'PAK MUCHLIS/LANTABUR',
                209 => 'JAZIRAH WISATA BU TIA', 210 => 'FATHONI RAFA GRUP', 211 => 'MATOUR',
                212 => 'PAK LUTFI BELI HOTEL', 213 => 'JAZIRAH WISATA BU TIA', 214 => 'EMABROR',
                215 => 'PAK LUTFI BELI HOTEL', 216 => 'PAK LUTFI BELI HOTEL', 217 => 'PAK MUCHLIS/LANTABUR',
                218 => 'ALMEERA TOUR & TRAVEL', 219 => 'PAK MAKSUM', 220 => 'BANG HERY',
                221 => 'BU INDAH AL AZIZ', 222 => 'EMABROR', 223 => 'TALBIYAH BELI HOTEL',
            ]],
            'JAN 2027' => ['keep' => null, 'del' => [], 'rows' => [
                103 => 'AL KHIDMAT HARAMAIN', 104 => 'PAK ADAM JEMBER',
                105 => 'PAK ADAM JEMBER', 106 => 'PAK REZA ALFIR',
            ]],
            'FEB 2027' => ['keep' => null, 'del' => [], 'rows' => [
                62 => 'NURFALAH BELI HOTEL', 63 => 'PAK REZA ALFIR',
            ]],
        ];
    }

    public function up()
    {
        if (!Schema::hasTable('hotel_groups')) return;
        DB::statement("ALTER TABLE `hotel_groups` MODIFY COLUMN `source_category` ENUM('KANTOR','AGEN','BELI_HOTEL') NOT NULL DEFAULT 'AGEN'");
        $now = now();
        foreach ($this->getSheetMaps() as $sheet => $cfg) {
            $touchedParents = [];
            foreach ($cfg['del'] as $delRow) {
                $strays = DB::table('hotel_allocations')->where('remarks', 'like', "Sheet: {$sheet} Row: {$delRow}%")->get();
                foreach ($strays as $sa) {
                    if (is_numeric(trim((string) $sa->hotel_name_raw))) {
                        DB::table('hotel_allocation_rooms')->where('allocation_id', $sa->id)->delete();
                        DB::table('hotel_allocations')->where('id', $sa->id)->delete();
                    }
                }
            }
            foreach ($cfg['rows'] as $rowNum => $buyerName) {
                $allocs = DB::table('hotel_allocations')
                    ->join('hotel_groups', 'hotel_allocations.group_id', '=', 'hotel_groups.id')
                    ->where('hotel_groups.source_category', '!=', 'BELI_HOTEL')
                    ->where('hotel_groups.source_sheet', $sheet)
                    ->where(function ($q) use ($sheet, $rowNum) {
                        $q->where('hotel_allocations.remarks', '=', "Sheet: {$sheet} Row: {$rowNum}")
                          ->orWhere('hotel_allocations.remarks', 'like', "Sheet: {$sheet} Row: {$rowNum} |%");
                    })
                    ->select('hotel_allocations.*')->get();
                foreach ($allocs as $alloc) {
                    $touchedParents[$alloc->group_id] = true;
                    $sheetSlug = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $sheet), 0, 12));
                    $nameSlug = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $buyerName), 0, 20));
                    $depDate = $alloc->check_in ?: null;
                    $code = substr('BLH-' . $sheetSlug . '-' . ($depDate ?: 'ND') . '-' . $nameSlug . '-R' . $rowNum, 0, 100);
                    $existing = DB::table('hotel_groups')->where('group_code', $code)->first();
                    $newGid = $existing ? $existing->id : DB::table('hotel_groups')->insertGetId([
                        'group_code' => $code, 'group_name' => substr($buyerName, 0, 150),
                        'source_category' => 'BELI_HOTEL', 'office_brand' => null,
                        'departure_date' => $depDate, 'total_pax' => 0,
                        'duration_days' => $alloc->total_nights ? ($alloc->total_nights . 'N') : null,
                        'flight_route' => null,
                        'program_order' => strtoupper((string) $alloc->city) === 'MAKKAH' ? 'MAKKAH_FIRST' : 'MADINAH_FIRST',
                        'guide_name' => null, 'season_type' => 'umroh_reguler',
                        'source_sheet' => $sheet, 'record_origin' => 'SCHEDULE',
                        'notes' => null, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                    DB::table('hotel_allocations')->where('id', $alloc->id)->update([
                        'group_id' => $newGid, 'allocated_pax' => 0, 'updated_at' => $now,
                    ]);
                }
            }
            foreach (array_keys($touchedParents) as $pid) {
                DB::table('hotel_groups')->where('id', $pid)->update(['notes' => $cfg['keep'], 'updated_at' => $now]);
            }
        }
    }

    public function down()
    {
        if (Schema::hasTable('hotel_groups')) {
            DB::table('hotel_groups')->where('source_category', 'BELI_HOTEL')->update(['source_category' => 'AGEN']);
            DB::statement("ALTER TABLE `hotel_groups` MODIFY COLUMN `source_category` ENUM('KANTOR','AGEN') NOT NULL DEFAULT 'AGEN'");
        }
    }
}
