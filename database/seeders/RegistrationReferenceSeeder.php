<?php

namespace Database\Seeders;

use App\Models\RegistrationDistrict;
use App\Models\RegistrationLanguage;
use App\Models\RegistrationState;
use Illuminate\Database\Seeder;

class RegistrationReferenceSeeder extends Seeder
{
    public function run(): void
    {
        $states = [
            'Kerala' => ['Alappuzha', 'Ernakulam', 'Idukki', 'Kannur', 'Kasaragod', 'Kollam', 'Kottayam', 'Kozhikode', 'Malappuram', 'Palakkad', 'Pathanamthitta', 'Thiruvananthapuram', 'Thrissur', 'Wayanad'],
            'Tamil Nadu' => ['Ariyalur', 'Chengalpattu', 'Chennai', 'Coimbatore', 'Cuddalore', 'Dharmapuri', 'Dindigul', 'Erode', 'Kallakurichi', 'Kancheepuram', 'Karur', 'Krishnagiri', 'Madurai', 'Mayiladuthurai', 'Nagapattinam', 'Namakkal', 'The Nilgiris', 'Perambalur', 'Pudukkottai', 'Ramanathapuram', 'Ranipet', 'Salem', 'Sivaganga', 'Tenkasi', 'Thanjavur', 'Theni', 'Thoothukudi', 'Tiruchirappalli', 'Tirunelveli', 'Tirupathur', 'Tiruppur', 'Tiruvallur', 'Tiruvannamalai', 'Tiruvarur', 'Vellore', 'Viluppuram', 'Virudhunagar'],
        ];
        foreach ($states as $stateName => $districts) {
            $state = RegistrationState::updateOrCreate(['name' => $stateName]);
            foreach ($districts as $district) {
                RegistrationDistrict::updateOrCreate(['state_id' => $state->id, 'name' => $district]);
            }
        }
        foreach ([['code' => 'en', 'name' => 'English'], ['code' => 'ml', 'name' => 'Malayalam'], ['code' => 'ta', 'name' => 'Tamil']] as $language) {
            RegistrationLanguage::updateOrCreate(['code' => $language['code']], $language);
        }
    }
}
