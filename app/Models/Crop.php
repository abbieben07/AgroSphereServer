<?php

namespace App\Models;

use App\Enums\Crop\Category;
use App\Enums\Crop\Lifecycle;
use App\Enums\Crop\Pathway;
use App\Enums\Crop\Stage;
use App\Enums\Plot\Soil;
use Database\Factories\CropFactory;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

/**
 * @property int $id
 * @property string $name
 * @property string $code
 * @property-read ?string $scientific_name
 * @property ?string $family
 * @property ?string $genus
 * @property ?string $species
 * @property ?Category $category
 * @property ?Lifecycle $lifecycle
 * @property ?Pathway $photosynthetic_pathway
 * @property ?int $germination_days
 * @property ?int $maturity_days
 * @property ?array $temperature
 * @property ?array $rainfall
 * @property ?array $soil_ph
 * @property Collection<int, Soil>|null $soil_types
 * @property ?string $root_depth
 * @property Collection<int, Stage>|null $growth_stages
 * @property ?string $description
 * @property ?array $metadata
 */
class Crop extends Model
{
    /** @use HasFactory<CropFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $appends = ["scientific_name"];

    protected $fillable = [
        "name",
        "code",
        "family",
        "genus",
        "species",
        "category",
        "lifecycle",
        "photosynthetic_pathway",
        "germination_days",
        "maturity_days",
        "temperature",
        "rainfall",
        "soil_ph",
        "soil_types",
        "root_depth",
        "growth_stages",
        "description",
        "metadata",
    ];

    protected function casts(): array
    {
        return [
            "category"               => Category::class,
            "lifecycle"              => Lifecycle::class,
            "photosynthetic_pathway" => Pathway::class,
            "germination_days"       => "integer",
            "maturity_days"          => "integer",
            "temperature"            => "array",
            "rainfall"               => "array",
            "soil_ph"                => "array",
            "soil_types"             => AsEnumCollection::of(Soil::class),
            "root_depth"             => "decimal:4",
            "growth_stages"          => AsEnumCollection::of(Stage::class),
            "metadata"               => "array",
        ];
    }

    protected function scientificName(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (blank($this->genus) || blank($this->species)) {
                return null;
            }

            return ucfirst(strtolower(trim($this->genus))) . " " . strtolower(trim($this->species));
        });
    }

    public function varieties(): HasMany
    {
        return $this->hasMany(Variety::class);
    }

    public function cultivations(): HasMany
    {
        return $this->hasMany(Cultivation::class);
    }
}
