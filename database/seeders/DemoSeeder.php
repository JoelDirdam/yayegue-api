<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ReservationStatus;
use App\Enums\TimeBlockType;
use App\Enums\UserRole;
use App\Models\AvailabilitySchedule;
use App\Models\Business;
use App\Models\CustomerProfile;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\TimeBlock;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $specialist = User::query()->create([
            'name' => 'Especialista Demo',
            'email' => 'specialist@yayegue.com',
            'password' => 'Specialist123!',
            'role' => UserRole::Specialist,
            'email_verified_at' => now(),
        ]);

        $business = Business::query()->create([
            'user_id' => $specialist->id,
            'name' => 'Salón de Belleza Demo',
            'slug' => Str::slug('Salón de Belleza Demo'),
            'description' => 'Negocio de demostración para Yayegue.',
            'phone' => '+525551234567',
            'city' => 'Ciudad de México',
            'state' => 'CDMX',
            'is_active' => true,
        ]);

        $specialist->update(['business_id' => $business->id]);

        $client = User::query()->create([
            'name' => 'Cliente Demo',
            'email' => 'client@yayegue.com',
            'password' => 'Client123!',
            'role' => UserRole::Client,
            'email_verified_at' => now(),
        ]);

        $corte = Service::query()->create([
            'business_id' => $business->id,
            'name' => 'Corte',
            'description' => 'Corte de cabello',
            'duration_minutes' => 30,
            'price' => 150.00,
            'is_active' => true,
        ]);

        Service::query()->create([
            'business_id' => $business->id,
            'name' => 'Tinte',
            'description' => 'Tinte completo',
            'duration_minutes' => 90,
            'price' => 350.00,
            'is_active' => true,
        ]);

        Service::query()->create([
            'business_id' => $business->id,
            'name' => 'Manicure',
            'description' => 'Manicure básico',
            'duration_minutes' => 45,
            'price' => 120.00,
            'is_active' => true,
        ]);

        foreach ([1, 2, 3, 4, 5] as $dayOfWeek) {
            AvailabilitySchedule::query()->create([
                'business_id' => $business->id,
                'day_of_week' => $dayOfWeek,
                'start_time' => '09:00:00',
                'end_time' => '18:00:00',
                'is_active' => true,
            ]);
        }

        AvailabilitySchedule::query()->create([
            'business_id' => $business->id,
            'day_of_week' => 6,
            'start_time' => '09:00:00',
            'end_time' => '14:00:00',
            'is_active' => true,
        ]);

        $nextSaturday = Carbon::now()->next(Carbon::SATURDAY)->startOfDay();
        $nextSunday = (clone $nextSaturday)->addDay()->endOfDay();

        TimeBlock::query()->create([
            'business_id' => $business->id,
            'type' => TimeBlockType::Vacation,
            'starts_at' => $nextSaturday,
            'ends_at' => $nextSunday,
            'reason' => 'Vacaciones — fin de semana largo',
        ]);

        $customerProfile = CustomerProfile::query()->create([
            'business_id' => $business->id,
            'user_id' => $client->id,
            'name' => $client->name,
            'email' => $client->email,
        ]);

        $reservationStart = Carbon::now()->next(Carbon::MONDAY)->setTime(10, 0);
        $reservationEnd = (clone $reservationStart)->addMinutes($corte->duration_minutes);

        Reservation::query()->create([
            'business_id' => $business->id,
            'service_id' => $corte->id,
            'customer_profile_id' => $customerProfile->id,
            'starts_at' => $reservationStart,
            'ends_at' => $reservationEnd,
            'status' => ReservationStatus::Confirmed,
            'created_by' => $client->id,
        ]);
    }
}
