<?php

namespace Database\Seeders;

use App\Enums\ItemStatus;
use App\Enums\MutationType;
use App\Enums\Role;
use App\Models\Account;
use App\Models\Affiliation;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\Location;
use App\Models\MaintenanceCheck;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceSchedule;
use App\Models\Mutation;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Model::withoutEvents(function (): void {
            DB::transaction(function (): void {
                $this->seedAccounts();
                [$departments, $locations, $affiliations] = $this->seedMasters();
                $employees = $this->seedEmployees($departments, $locations, $affiliations);
                $this->seedAssets($employees);
            });
        });
    }

    private function seedAccounts(): void
    {
        Account::query()->create([
            'username' => 'admin',
            'email' => 'admin@itam.test',
            'password' => Hash::make('password'),
            'role' => Role::Admin,
        ]);
        Account::query()->create([
            'username' => 'teknisi',
            'email' => 'teknisi@itam.test',
            'password' => Hash::make('password'),
            'role' => Role::Technician,
        ]);
        Account::query()->create([
            'username' => 'viewer',
            'email' => 'viewer@itam.test',
            'password' => Hash::make('password'),
            'role' => Role::Viewer,
        ]);
    }

    /**
     * @return array{0: array<string, Department>, 1: array<string, Location>, 2: array<string, Affiliation>}
     */
    private function seedMasters(): array
    {
        $departments = [];
        foreach ([
            'IT' => 'Information Technology',
            'FIN' => 'Finance',
            'HR' => 'Human Resources',
            'OPS' => 'Operations',
        ] as $code => $name) {
            $departments[$code] = Department::query()->create(['code' => $code, 'name' => $name]);
        }

        $locations = [];
        foreach ([
            'SLA' => 'Site Sei Lais',
            'MNB' => 'Site Menumbar',
            'JKT' => 'Jakarta Office',
        ] as $code => $name) {
            $locations[$code] = Location::query()->create(['code' => $code, 'name' => $name]);
        }

        $affiliations = [];
        foreach ([
            'MNK-SL' => 'PT. Menumbar Kaltim (Sei Lais)',
            'MNK-JK' => 'PT. Menumbar Kaltim (Jakarta)',
            'NSE' => 'PT. Nusantara Energi',
        ] as $code => $name) {
            $affiliations[$code] = Affiliation::query()->create(['code' => $code, 'name' => $name]);
        }

        foreach ([
            'CAT-LAP' => ['Laptop', 'Laptop'],
            'CAT-PC' => ['PC Desktop', 'PC Desktop'],
            'CAT-MON' => ['Monitor', 'Monitor'],
            'CAT-PRN' => ['Printer', 'Printer'],
            'CAT-SCN' => ['Scanner', 'Scanner'],
            'CAT-NET' => ['Networking', 'Networking'],
        ] as $code => [$short, $name]) {
            Category::query()->create(['code' => $code, 'name' => $name]);
        }

        foreach (['LEN' => 'Lenovo', 'ASU' => 'Asus', 'HP' => 'HP', 'DEL' => 'Dell', 'EPS' => 'Epson', 'APC' => 'APC', 'CAN' => 'Canon'] as $code => $name) {
            Brand::query()->create(['code' => $code, 'name' => $name]);
        }

        foreach (['BLK' => 'Hitam', 'SLV' => 'Silver', 'WHT' => 'Putih', 'GRY' => 'Abu-abu'] as $code => $name) {
            Color::query()->create(['code' => $code, 'name' => $name]);
        }

        Vendor::query()->create([
            'name' => 'PT. Sumber Komputer',
            'contact' => 'Budi Santoso',
            'phone' => '0812-3456-7890',
            'email' => 'sales@sumberkomputer.test',
            'address' => 'Jl. Industri No. 10, Balikpapan',
        ]);
        Vendor::query()->create([
            'name' => 'CV. Teknologi Mandiri',
            'contact' => 'Siti Aminah',
            'phone' => '0813-2222-1111',
            'email' => 'info@teknologimandiri.test',
            'address' => 'Jl. Merdeka No. 5, Jakarta',
        ]);

        return [$departments, $locations, $affiliations];
    }

    /**
     * @param  array<string, Department>  $departments
     * @param  array<string, Location>  $locations
     * @param  array<string, Affiliation>  $affiliations
     * @return array<int, Employee>
     */
    private function seedEmployees(array $departments, array $locations, array $affiliations): array
    {
        $rows = [
            ['EMP001', 'Andi Wijaya', 'IT', 'SLA', 'MNK-SL', '081200000001'],
            ['EMP002', 'Budi Santoso', 'IT', 'SLA', 'MNK-SL', '081200000002'],
            ['EMP003', 'Citra Lestari', 'FIN', 'SLA', 'MNK-SL', '081200000003'],
            ['EMP004', 'Dewi Kartika', 'HR', 'MNB', 'MNK-SL', '081200000004'],
            ['EMP005', 'Eko Prasetyo', 'OPS', 'MNB', 'MNK-SL', '081200000005'],
            ['EMP006', 'Fitriani', 'FIN', 'JKT', 'MNK-JK', '081200000006'],
            ['EMP007', 'Gilang Ramadhan', 'OPS', 'SLA', 'NSE', '081200000007'],
            ['EMP008', 'Hesti Purwanti', 'HR', 'JKT', 'MNK-JK', '081200000008'],
            ['EMP009', 'Indra Kusuma', 'IT', 'MNB', 'NSE', '081200000009'],
            ['EMP010', 'Joko Susilo', 'OPS', 'SLA', 'MNK-SL', '081200000010'],
            ['EMP011', 'Kartini Rahayu', 'FIN', 'MNB', 'MNK-SL', '081200000011'],
            ['EMP012', 'Lukman Hakim', 'IT', 'JKT', 'MNK-JK', '081200000012'],
        ];

        $employees = [];
        foreach ($rows as [$nik, $name, $dept, $loc, $aff, $phone]) {
            $employees[] = Employee::query()->create([
                'nik' => $nik,
                'name' => $name,
                'department_id' => $departments[$dept]->id,
                'location_id' => $locations[$loc]->id,
                'affiliation_id' => $affiliations[$aff]->id,
                'phone' => $phone,
                'email' => strtolower(str_replace(' ', '.', $name)).'@itam.test',
                'is_active' => true,
            ]);
        }

        return $employees;
    }

    /**
     * @param  array<int, Employee>  $employees
     */
    private function seedAssets(array $employees): void
    {
        $itDept = Department::query()->where('code', 'IT')->firstOrFail();
        $opsDept = Department::query()->where('code', 'OPS')->firstOrFail();
        $finDept = Department::query()->where('code', 'FIN')->firstOrFail();
        $categories = Category::query()->pluck('id', 'name');
        $brands = Brand::query()->pluck('id', 'name');
        $colors = Color::query()->pluck('id', 'name');
        $vendors = Vendor::query()->orderBy('id')->get();
        $admin = Account::query()->where('username', 'admin')->firstOrFail();
        $technician = Account::query()->where('username', 'teknisi')->firstOrFail();

        $groups = [
            ['Laptop Lenovo ThinkPad E14', $itDept->id, 'Laptop', 'Lenovo'],
            ['Laptop Asus A1404Z', $itDept->id, 'Laptop', 'Asus'],
            ['PC Desktop HP ProDesk 400 G7', $opsDept->id, 'PC Desktop', 'HP'],
            ['Monitor Dell P2422H', $itDept->id, 'Monitor', 'Dell'],
            ['Printer Epson L3210', $finDept->id, 'Printer', 'Epson'],
            ['Scanner Canon DR-C225', $finDept->id, 'Scanner', 'Canon'],
            ['UPS APC Back-UPS 650VA', $opsDept->id, 'Networking', 'APC'],
            ['Laptop Dell Latitude 3420', $itDept->id, 'Laptop', 'Dell'],
        ];

        $itemGroups = [];
        foreach ($groups as [$name, $deptId, $category, $brand]) {
            $itemGroups[] = ItemGroup::query()->create([
                'name' => $name,
                'department_id' => $deptId,
                'category_id' => $categories[$category],
                'brand_id' => $brands[$brand],
            ]);
        }

        $colorList = [$colors['Hitam'], $colors['Silver'], $colors['Abu-abu']];
        $items = [];
        $codeSequence = 110000;
        for ($i = 0; $i < 42; $i++) {
            $group = $itemGroups[$i % count($itemGroups)];
            $purchase = Carbon::create(2023 + ($i % 3), (($i * 5) % 12) + 1, (($i * 7) % 27) + 1);
            $codeSequence++;

            $items[] = Item::query()->create([
                'code' => 'ITM-MKIT'.str_pad((string) $codeSequence, 8, '0', STR_PAD_LEFT),
                'name' => $group->name.' Unit '.($i + 1),
                'item_group_id' => $group->id,
                'vendor_id' => $vendors[$i % $vendors->count()]->id,
                'color_id' => $colorList[$i % count($colorList)],
                'purchase_date' => $purchase->toDateString(),
                'specification' => 'Intel Core i5, RAM 8GB, SSD 512GB',
                'price' => 4500000 + ($i * 175000),
                'quality' => 'Baik',
                'status' => ItemStatus::Available,
            ]);
        }

        $this->seedMutations($items, $employees, $admin);
        $this->seedMaintenance($items, $employees, $technician);
    }

    /**
     * @param  array<int, Item>  $items
     * @param  array<int, Employee>  $employees
     */
    private function seedMutations(array $items, array $employees, Account $admin): void
    {
        $next = 0;

        // Multi-item handover transactions (2 items each) for 6 employees.
        for ($tx = 0; $tx < 6; $tx++) {
            $transactionNo = 'MUT-2026100'.($tx + 1).'-0001';
            $employee = $employees[$tx];
            $date = Carbon::create(2026, 10, 5 + $tx);

            for ($j = 0; $j < 2; $j++) {
                $item = $items[$next++];
                $item->update(['status' => ItemStatus::Used]);
                Mutation::query()->create([
                    'transaction_no' => $transactionNo,
                    'item_id' => $item->id,
                    'employee_id' => $employee->id,
                    'affiliation_id' => $employee->affiliation_id,
                    'type' => MutationType::Handover,
                    'mutation_date' => $date->toDateString(),
                    'notes' => 'Serah terima aset baru',
                    'created_by' => $admin->id,
                ]);
            }
        }

        // Transfer one item to another employee.
        $transferItem = $items[$next++];
        $transferItem->update(['status' => ItemStatus::Used]);
        Mutation::query()->create([
            'transaction_no' => 'MUT-20261101-0001',
            'item_id' => $transferItem->id,
            'employee_id' => $employees[0]->id,
            'affiliation_id' => $employees[0]->affiliation_id,
            'type' => MutationType::Handover,
            'mutation_date' => '2026-11-01',
            'notes' => 'Serah terima awal',
            'created_by' => $admin->id,
        ]);
        Mutation::query()->create([
            'transaction_no' => 'MUT-20261115-0001',
            'item_id' => $transferItem->id,
            'employee_id' => $employees[1]->id,
            'affiliation_id' => $employees[1]->affiliation_id,
            'type' => MutationType::Transfer,
            'mutation_date' => '2026-11-15',
            'from_employee_id' => $employees[0]->id,
            'notes' => 'Pindah pengguna',
            'created_by' => $admin->id,
        ]);

        // Returned item with full history.
        $returned = $items[$next++];
        $returned->update(['status' => ItemStatus::Used]);
        $handover = Mutation::query()->create([
            'transaction_no' => 'MUT-20261201-0001',
            'item_id' => $returned->id,
            'employee_id' => $employees[2]->id,
            'affiliation_id' => $employees[2]->affiliation_id,
            'type' => MutationType::Handover,
            'mutation_date' => '2026-12-01',
            'notes' => 'Pinjam pakai',
            'created_by' => $admin->id,
        ]);
        Mutation::query()->create([
            'transaction_no' => 'MUT-20261210-0001',
            'item_id' => $returned->id,
            'employee_id' => $employees[2]->id,
            'affiliation_id' => $employees[2]->affiliation_id,
            'type' => MutationType::Return,
            'mutation_date' => '2026-12-10',
            'notes' => 'Dikembalikan dalam kondisi baik',
            'previous_mutation_id' => $handover->id,
            'returned_at' => '2026-12-10 10:00:00',
            'created_by' => $admin->id,
        ]);
        $handover->update(['returned_at' => '2026-12-10 10:00:00']);
        $returned->update(['status' => ItemStatus::Available]);

        // Repair, destroyed, and damaged items.
        $items[$next]->update(['status' => ItemStatus::Repair]);
        $next++;
        $items[$next]->update(['status' => ItemStatus::Repair]);
        $next++;
        $items[$next]->update([
            'status' => ItemStatus::Destroyed,
            'disposed_at' => '2026-11-20 00:00:00',
            'disposal_reason' => 'Motherboard rusak permanen',
        ]);
        $next++;
        $items[$next]->update(['quality' => 'Rusak']);
        $next++;
        $items[$next]->update(['quality' => 'Rusak']);
        $next++;

        // Generate QR for first 10 items.
        foreach (array_slice($items, 0, 10) as $item) {
            $item->update(['qr_generated_at' => now()]);
        }
    }

    /**
     * @param  array<int, Item>  $items
     * @param  array<int, Employee>  $employees
     */
    private function seedMaintenance(array $items, array $employees, Account $technician): void
    {
        $usedItems = collect($items)->filter(fn (Item $item) => $item->status === ItemStatus::Used)->values();
        $scheduleIndex = 0;

        foreach ($usedItems as $index => $item) {
            $holder = Mutation::query()->active()->where('item_id', $item->id)->with('employee')->first()?->employee;
            if ($holder === null) {
                continue;
            }

            $quarter = $index < 4 ? 3 : 4;
            $year = 2026;
            $planned = Carbon::create($year, $quarter === 3 ? 8 : 11, 10 + $index);

            $schedule = MaintenanceSchedule::query()->create([
                'employee_id' => $holder->id,
                'item_id' => $item->id,
                'year' => $year,
                'quarter' => $quarter,
                'planned_date' => $planned->toDateString(),
                'technician_id' => $technician->id,
                'status' => $index < 5 ? 'done' : ($index === 5 ? 'draft' : 'scheduled'),
            ]);

            if ($index < 5) {
                $record = MaintenanceRecord::query()->create([
                    'schedule_id' => $schedule->id,
                    'ip_address' => '10.0.0.'.($index + 10),
                    'os' => 'Windows 11 Pro',
                    'record_date' => $planned->toDateString(),
                    'scanner_app' => 'Windows Defender',
                    'found' => 2,
                    'removed' => 2,
                    'issues' => 'Tidak ada',
                    'action' => 'Pembersihan rutin',
                    'notes' => 'Perangkat berjalan normal',
                    'user_consent' => true,
                    'submitted_at' => $planned->copy()->setTime(14, 0),
                    'submitted_by' => $technician->id,
                    'created_by' => $technician->id,
                ]);

                foreach (['ups', 'fan', 'hard_drive', 'memory', 'printer', 'scanner'] as $component) {
                    MaintenanceCheck::query()->create([
                        'record_id' => $record->id,
                        'section' => 'hardware',
                        'check_key' => $component,
                        'result' => in_array($component, ['printer', 'scanner'], true) ? 'N/A' : 'OK',
                        'note' => null,
                    ]);
                }

                foreach (['temp_files', 'browser_history', 'internet_files', 'check_os', 'remove_software', 'internet_connection'] as $key) {
                    MaintenanceCheck::query()->create([
                        'record_id' => $record->id,
                        'section' => 'os_prep',
                        'check_key' => $key,
                        'result' => 'Selesai',
                        'note' => null,
                    ]);
                }
            }
            $scheduleIndex++;
        }

        // Upcoming Q1 2027 schedules for two users.
        foreach ($employees as $index => $employee) {
            if ($index >= 2) {
                break;
            }
            $item = $usedItems[$index] ?? $usedItems->first();
            if ($item === null) {
                continue;
            }
            MaintenanceSchedule::query()->firstOrCreate([
                'item_id' => $item->id,
                'year' => 2027,
                'quarter' => 1,
            ], [
                'employee_id' => $employee->id,
                'planned_date' => '2027-02-'.str_pad((string) (10 + $index), 2, '0', STR_PAD_LEFT),
                'technician_id' => $technician->id,
                'status' => 'scheduled',
            ]);
        }
    }
}
