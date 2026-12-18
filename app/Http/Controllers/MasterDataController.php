<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Designation;
use App\Models\DosageForm;
use App\Models\GenericName;
use App\Models\Manufacturer;
use App\Models\MedicineCategory;
use App\Models\Unit;
use Illuminate\Http\Request;

class MasterDataController extends Controller
{
    public function index()
    {
        $stats = [
            'categories_count' => MedicineCategory::count(),
            'generics_count' => GenericName::count(),
            'manufacturers_count' => Manufacturer::count(),
            'dosage_forms_count' => DosageForm::count(),
            'units_count' => Unit::count(),
            'departments_count' => Department::count(),
            'designations_count' => Designation::count(),
        ];

        return view('master-data.index', compact('stats'));
    }
}
