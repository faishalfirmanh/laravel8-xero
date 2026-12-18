<?php

namespace App\Models\Hotel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelGroup extends Model
{
    use HasFactory;

    protected $table = 'hotel_groups';

    public const OFFICE_BRANDS = [
        'NAMIROH' => ['code' => 'NAMIROH', 'label' => 'Namiroh', 'color_name' => 'Orange', 'color' => '#fd7e14', 'bg' => '#fff4e6', 'text' => '#ffffff', 'emoji' => '🟠'],
        'ANTRAV'  => ['code' => 'ANTRAV',  'label' => 'Antrav',  'color_name' => 'Biru', 'color' => '#0d6efd', 'bg' => '#e7f1ff', 'text' => '#ffffff', 'emoji' => '🔵'],
        'TAJALLI' => ['code' => 'TAJALLI', 'label' => 'Tajalli', 'color_name' => 'Ungu', 'color' => '#6f42c1', 'bg' => '#f3ebff', 'text' => '#ffffff', 'emoji' => '🟣'],
        'ELQUBA'  => ['code' => 'ELQUBA',  'label' => 'ElQuba',  'color_name' => 'Orange Gelap', 'color' => '#c2410c', 'bg' => '#ffedd5', 'text' => '#ffffff', 'emoji' => '🟧'],
        'RIHLAH'  => ['code' => 'RIHLAH',  'label' => 'Rihlah',  'color_name' => 'Pink', 'color' => '#d63384', 'bg' => '#fce7f3', 'text' => '#ffffff', 'emoji' => '🩷'],
    ];

    public const SYARIKAH_PATTERNS = [
        'ALIF BUROQ', 'ALIF-BUROQ', 'ALIF- BUROQ', 'BINTANG GLOBAL',
        'NIDA UTAMA', 'VILLA RETAJ', 'MERAJ AL DIYAFA', 'MAWAKEB', 'MAWAKIB',
        'ALMISKHA', 'MR SAAD', 'ASTON', 'MALIKA', 'DIYAR AL DIWANIYAH',
        'RS VILLA', 'ABU AHMAD', 'HIJRAH GOLDEN', 'MAYSAN', 'ELROWAD', 'KUNUZ',
        'TAWAF', 'ANGHOM', 'AHLAM GOLDEN', 'MANAZIL RAFIDZIN', 'GLOBAL FULCRUM',
        'AL BAYAN', 'MIDHAL AL AEZ', 'MIDHAL AL AEZZ', 'BASANBOL', 'DREAM INDO',
        'MANAZIL WISAM', 'BUNDA RISMA', 'RAFA HANDLING', 'YAQUT ATTALAYE',
        'MR MUHAMMAD', 'MR-MUHAMMAD', 'BAKKAH STAR', 'BAKKAH',
        'RAHA HANDLING', 'RAHA MADINAH', 'RAHA AUG', 'RAHA JUN', 'TAIBA', 'MR AZHAR',
    ];

    protected $fillable = [
        'group_code', 'group_name', 'source_category', 'office_brand',
        'departure_date', 'total_pax', 'duration_days', 'flight_route',
        'program_order', 'guide_name', 'season_type', 'source_sheet',
        'record_origin', 'notes',
    ];

    protected $casts = [
        'departure_date' => 'date:Y-m-d',
        'total_pax'      => 'integer',
    ];

    protected $appends = ['brand_meta'];

    public static function detectOfficeBrand(?string $groupName): ?string
    {
        if (empty($groupName)) return null;
        $upper = strtoupper(trim($groupName));
        if (preg_match('/\bEL[\s\-]?QUBA\b/i', $upper)) return 'ELQUBA';
        if (preg_match('/\b(AN[\s\-]?)?NAMIROH\b/i', $upper)) return 'NAMIROH';
        if (preg_match('/\bANTRAV\b/i', $upper)) return 'ANTRAV';
        if (preg_match('/\bTAJALLI\b/i', $upper)) return 'TAJALLI';
        if (preg_match('/\bRIHLAH\b/i', $upper)) return 'RIHLAH';
        return null;
    }

    public static function detectSourceCategory(?string $groupName, ?string $explicit = null): string
    {
        if (!empty($explicit)) {
            $expUpper = strtoupper(trim($explicit));
            if ($expUpper === 'BELI_HOTEL' || $expUpper === 'BELI HOTEL') {
                return 'BELI_HOTEL';
            }
        }
        if (self::detectOfficeBrand($groupName) !== null) return 'KANTOR';
        if (!empty($explicit)) {
            $expUpper = strtoupper(trim($explicit));
            if ($expUpper === 'AGENT') $expUpper = 'AGEN';
            if (in_array($expUpper, ['KANTOR', 'AGEN'], true)) {
                return $expUpper;
            }
        }
        return 'AGEN';
    }

    public static function isBeliHotelHeaderRow(?string $colA, ?string $colB): bool
    {
        $a = strtoupper(trim((string) $colA));
        $b = strtoupper(trim((string) $colB));
        return (bool) (preg_match('/^BELI\s+HOTEL$/i', $a) || preg_match('/^BELI\s+HOTEL$/i', $b));
    }

    public static function isLikelySyarikahName(?string $name): bool
    {
        if (empty($name)) return false;
        $clean = strtoupper(trim($name));
        $clean = preg_replace('/^GRUP\s+/i', '', $clean);
        $clean = preg_replace('/\s*#\d+$/', '', $clean);
        $clean = preg_replace('/\s*\(\d+\)$/', '', $clean);
        $clean = trim(preg_replace('/\s+/', ' ', $clean));
        if (empty($clean) || self::detectOfficeBrand($clean) !== null) return false;

        foreach (self::SYARIKAH_PATTERNS as $pat) {
            if ($clean === $pat || preg_match('/^' . preg_quote($pat, '/') . '(\s+\d+)?$/i', $clean)) {
                return true;
            }
        }
        return (bool) preg_match('/^(CONF[\.\-\s]|BR[_\-]\d)/i', $clean);
    }

    public static function isScheduleNoteRow(?string $text): bool
    {
        if (empty($text)) return true;
        $upper = strtoupper(trim($text));
        foreach ([
            '/^GUIDE\s+SENDIRI/i', '/^CANCEL(\s+FLIGHT|\s+HOTEL|\s+GRUP)?$/i',
            '/^MAKK?AH\s+DULU/i', '/^MADINAH\s+DULU/i', '/^\d+\s*PAX\s+TANPA\s+BED/i',
            '/^TANPA\s+BED/i', '/^PINDAH\s+/i', '/^EXTEND\b/i', '/^NO\s+HOTEL\b/i',
            '/^FREE\b/i', '/^TOTAL\b/i', '/^GROUP$/i',
            '/^(JAN|FEB|MAR|APR|MEI|MAY|JUN|JUL|AGU|AUG|SEP|OKT|OCT|NOV|DES|DEC)[A-Z]*\s+\d{2,4}$/i',
        ] as $regex) {
            if (preg_match($regex, $upper)) return true;
        }
        return false;
    }

    public function getBrandMetaAttribute(): ?array
    {
        if (strtoupper((string) $this->source_category) === 'BELI_HOTEL') {
            return null;
        }
        $brand = $this->office_brand ?: self::detectOfficeBrand($this->group_name);
        return ($brand && isset(self::OFFICE_BRANDS[$brand])) ? self::OFFICE_BRANDS[$brand] : null;
    }

    public function allocations()
    {
        return $this->hasMany(HotelAllocation::class, 'group_id');
    }

    public function extraZiarahs()
    {
        return $this->hasMany(HotelExtraZiarah::class, 'group_id');
    }
}

