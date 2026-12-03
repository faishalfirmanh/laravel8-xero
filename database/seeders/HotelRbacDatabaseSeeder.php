<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MasterData\MasterRoleUser;
use App\Models\MasterData\Menu;
use App\Models\Config\RoleUsers;
use App\Models\Config\RoleMenus;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class HotelRbacDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds for Hotel Namiroh User Group (Database RBAC)
     *
     * @return void
     */
    public function run()
    {
        DB::beginTransaction();
        try {
            // 1. Buat / Update Master Role: hotel-namiroh
            $role = MasterRoleUser::updateOrCreate(
                ['nama_role' => 'hotel-namiroh'],
                [
                    'is_active'       => 1,
                    'created_by'      => 1,
                    'guard_name'      => 'api',
                    'busines_line_id' => 2,
                ]
            );

            // 2. Buat / Update Master Menu: namiroh-hotel
            $menu = Menu::updateOrCreate(
                ['slug' => 'namiroh-hotel'],
                [
                    'nama_menu'  => 'Namiroh Hotel',
                    'slug'       => 'namiroh-hotel',
                    'route_name' => 'namiroh-hotel',
                    'module'     => 'hotel',
                    'parent_id'  => null,
                    'urutan'     => 10,
                    'is_active'  => true,
                ]
            );

            // 3. Kaitkan Role dengan Menu di role_menuses
            RoleMenus::updateOrCreate(
                [
                    'role_id' => $role->id,
                    'menu_id' => $menu->id,
                ],
                [
                    'role_id' => $role->id,
                    'menu_id' => $menu->id,
                ]
            );

            // 4. Daftarkan / Verifikasi Akun Pengguna Khusus dengan Hak Akses Sama
            $hotelUsers = [
                [
                    'name'     => 'Tim Rihlah Hotel',
                    'email'    => 'rihlah@mail.com',
                    'password' => 'wwwfacebookcom1A',
                ],
                [
                    'name'     => 'Hana Alokasi Hotel',
                    'email'    => 'hana@mail.com',
                    'password' => 'wwwfacebookcom1A',
                ],
                [
                    'name'     => 'Fahrul Kas Lapangan',
                    'email'    => 'fahrul@mail.com',
                    'password' => 'wwwfacebookcom1A',
                ],
                [
                    'name'     => 'Nia Keuangan Hotel',
                    'email'    => 'nia@email.com',
                    'password' => 'wwwfacebookcom1A',
                ],
                [
                    'name'     => 'Dr. Moch Yasin',
                    'email'    => 'yasin@namiroh.com',
                    'password' => 'wwwfacebookcom1A',
                ],
            ];

            foreach ($hotelUsers as $uData) {
                $user = User::updateOrCreate(
                    ['email' => $uData['email']],
                    [
                        'name'     => $uData['name'],
                        'email'    => $uData['email'],
                        'password' => Hash::make($uData['password']),
                        'ket_role' => 'hotel-namiroh',
                    ]
                );

                // Hubungkan user ke role hotel-namiroh di role_users
                RoleUsers::updateOrCreate(
                    [
                        'role_id' => $role->id,
                        'user_id' => $user->id,
                    ],
                    [
                        'role_id' => $role->id,
                        'user_id' => $user->id,
                    ]
                );
            }

            DB::commit();
            return [
                'status'  => true,
                'message' => 'RBAC Hotel Namiroh berhasil di-seed (4 User terdaftar dengan hak akses sama)',
                'role_id' => $role->id,
                'menu_id' => $menu->id,
                'users'   => array_column($hotelUsers, 'email'),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
