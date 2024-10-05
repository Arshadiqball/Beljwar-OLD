<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;

class UserService
{
    public function getUsersByCategory($categoryId)
    {
        // Raw SQL query to fetch users based on the category_id
        $users = DB::select('
            SELECT u.*
            FROM public.users u
            WHERE u.id IN (
                SELECT vp.user_id
                FROM public.vendor_packages vp
                WHERE vp.id IN (
                    SELECT vpc.vendor_package_id
                    FROM public.vendor_package_categories vpc
                    WHERE vpc.category_id = ?
                )
            )
        ', [$categoryId]);

        return $users; // Return the result set
    }
}
