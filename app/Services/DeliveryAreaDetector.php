<?php

namespace App\Services;

/**
 * Delivery-area detection from the customer's free-text address.
 *
 * Port of the running site's lcm_detect_delivery_area(): outside-Dhaka
 * localities are checked first, then Dhaka City Corporation localities
 * (Bangla + common English spellings). The bare word "Dhaka" is NOT
 * matched on purpose — many outside-city addresses still contain
 * "Dhaka" as the district. Unknown addresses default to outside_dhaka.
 *
 * Returns 'inside_dhaka' | 'outside_dhaka' (the values the orders
 * table and the checkout form use).
 */
class DeliveryAreaDetector
{
    public static function detect(string $address): string
    {
        $normalized = mb_strtolower($address, 'UTF-8');
        $normalized = preg_replace('/[\s,;|\/\\\-_.()]+/u', ' ', $normalized);
        $normalized = trim((string) $normalized);

        // Outside-Dhaka exclusions (checked first).
        $outsideDhaka = [
            'সাভার', 'savar', 'savhar', 'আশুলিয়া', 'আশুলিয়া', 'ashulia', 'ashuliya', 'কেরানীগঞ্জ',
            'কেরানিগঞ্জ', 'keraniganj', 'keranigonj', 'ধামরাই', 'dhamrai', 'dhamray', 'দোহার', 'dohar',
            'নবাবগঞ্জ', 'নওয়াবগঞ্জ', 'নওয়াবগঞ্জ', 'nawabganj', 'nawabgonj', 'হেমায়েতপুর', 'হেমায়েতপুর',
            'hemayetpur', 'hemayet por', 'বিরুলিয়া', 'বিরুলিয়া', 'birulia',
        ];
        foreach ($outsideDhaka as $term) {
            if ($term !== '' && mb_strpos($normalized, $term) !== false) {
                return 'outside_dhaka';
            }
        }

        // Dhaka City Corporation area names.
        $dhakaCity = [
            'ঢাকা সিটি', 'dhaka city', 'dhaka metropolitan', 'ঢাকা মহানগর', 'উত্তরা', 'uttara',
            'উত্তরা মডেল টাউন', 'uttara model town', 'আব্দুল্লাহপুর', 'abdullahpur', 'দক্ষিণখান',
            'dakshinkhan', 'দক্ষিণ খান', 'dakkhin khan', 'উত্তরখান', 'uttarkhan', 'উত্তর খান', 'খিলক্ষেত',
            'khilkhet', 'কুড়িল', 'কুড়িল', 'kuril', 'কুড়াতলী', 'kuratoli', 'জোয়ারসাহারা', 'joar sahara',
            'joarsahara', 'নিকুঞ্জ', 'nikunja', 'nikunj', 'কাওলার', 'kawlar', 'কাওলা', 'kawla', 'আশকোনা',
            'ashkona', 'আজমপুর', 'azampur', 'দিয়াবাড়ি', 'দিয়াবাড়ি', 'diabari', 'diya bari', 'তুরাগ',
            'turag', 'বাউনিয়া', 'baunia', 'রানাভোলা', 'ranavola', 'ফায়দাবাদ', 'faydabad', 'কামারপাড়া',
            'kamarpara', 'ধউর', 'dhaur', 'ভাটুলিয়া', 'bhatulia', 'মিরপুর', 'mirpur', 'পল্লবী', 'pallabi',
            'pallobi', 'রূপনগর', 'rupnagar', 'কালশী', 'kalshi', 'দুয়ারীপাড়া', 'duaripara', 'শেওড়াপাড়া',
            'শেওড়াপাড়া', 'shewrapara', 'কাজীপাড়া', 'কাজীপাড়া', 'kazipara', 'সেনপাড়া পর্বতা',
            'senpara parbata', 'কাফরুল', 'kafrul', 'ইব্রাহিমপুর', 'ibrahimpur', 'কচুক্ষেত', 'kachukhet',
            'কচুক্ষেত', 'kochukhet', 'ভাষানটেক', 'ভাসানটেক', 'bhashantek', 'vasantek', 'মানিকদী', 'manikdi',
            'মাটিকাটা', 'matikata', 'ধামালকোট', 'dhamalkot', 'ক্যান্টনমেন্ট', 'cantonment', 'বাইগারটেক',
            'baigartek', 'বালুঘাট', 'balughat', 'আলুব্দীরটেক', 'alubdirtek', 'গুলশান', 'gulshan', 'বনানী',
            'বনানি', 'banani', 'বারিধারা', 'baridhara', 'শাহজাদপুর', 'shahjadpur', 'shahzadpur',
            'কালাচাঁদপুর', 'kalachandpur', 'কড়াইল', 'korail', 'karail', 'মহাখালী', 'মহাখালি', 'mohakhali',
            'mahakhali', 'নিকেতন', 'niketan', 'বাড্ডা', 'badda', 'মেরুল বাড্ডা', 'merul badda', 'ভাটারা',
            'vatara', 'bhatara', 'নূরেরচালা', 'নুরেরচালা', 'nurerchala', 'খিলবাড়িরটেক', 'khilbarirtek',
            'ছোলমাইদ', 'sholmaid', 'ডুমনি', 'dumni', 'পাতিরা', 'patira', 'বেরাইদ', 'beraid', 'বসুন্ধরা',
            'bashundhara', 'basundhara', 'বসুন্ধরা আবাসিক', 'bashundhara r/a', 'রামপুরা', 'rampura', 'উলন',
            'ulon', 'হাজীপাড়া', 'hajipara', 'খিলগাঁও', 'খিলগাও', 'khilgaon', 'khil gaon', 'মালিবাগ',
            'malibagh', 'malibag', 'চৌধুরীপাড়া', 'chowdhury para', 'chowdhurypara', 'সবুজবাগ', 'sabujbagh',
            'মগবাজার', 'mogbazar', 'moghbazar', 'বড় মগবাজার', 'boro mogbazar', 'নয়াটোলা', 'nayatola',
            'ইস্কাটন', 'eskaton', 'মিরবাগ', 'mirbagh', 'মধুবাগ', 'madhubagh', 'modhubagh', 'modhu bagh',
            'madhu bagh', 'হাতিরঝিল', 'hatirjheel', 'hatirjhil', 'বেগুনবাড়ী', 'বেগুনবাড়ি', 'begunbari',
            'তেজগাঁও শিল্প এলাকা', 'tejgaon industrial area', 'তেজগাঁও', 'তেজগাও', 'tejgaon', 'tejgoan',
            'নাখালপাড়া', 'nakhalpara', 'আরজতপাড়া', 'arjatpara', 'ফার্মগেট', 'farmgate', 'কারওয়ান বাজার',
            'কারওয়ান বাজার', 'karwan bazar', 'kawran bazar', 'kawranbazar', 'তেজতুরী বাজার',
            'tejturi bazar', 'তেজকুনীপাড়া', 'tejkunipara', 'মনিপুরী পাড়া', 'monipuri para', 'আগারগাঁও',
            'আগারগাও', 'agargaon', 'শ্যামলী বাগ', 'shyamoli bag', 'মোহাম্মদপুর', 'mohammadpur',
            'mohammedpur', 'mohamadpur', 'মোহাম্মদীয়া হাউজিং', 'mohammadiya housing', 'আদাবর', 'adabor',
            'শ্যামলী', 'শ্যামলি', 'shyamoli', 'কল্যাণপুর', 'কল্যানপুর', 'kallyanpur', 'kalyanpur',
            'লালমাটিয়া', 'lalmatia', 'বছিলা', 'বসিলা', 'bosila', 'bashila', 'রায়ের বাজার', 'rayer bazar',
            'ray-er bazar', 'ধানমন্ডি', 'dhanmondi', 'জিগাতলা', 'zigatola', 'jigatola', 'হাজারীবাগ',
            'হাজারিবাগ', 'hazaribagh', 'hazaribag', 'সুলতানগঞ্জ', 'sultanganj', 'জাফরাবাদ', 'zafrabad',
            'ঝিগাতলা', 'jhigatola', 'সাতমসজিদ', 'satmasjid', 'রমনা', 'ramna', 'শাহবাগ', 'shahbag', 'পল্টন',
            'paltan', 'মতিঝিল', 'motijheel', 'motijhil', 'কাকরাইল', 'kakrail', 'শান্তিনগর', 'shantinagar',
            'সেগুনবাগিচা', 'segunbagicha', 'পরীবাগ', 'paribag', 'বাংলামোটর', 'banglamotor', 'পান্থপথ',
            'panthapath', 'কাঁঠালবাগান', 'kathalbagan', 'নিউ মার্কেট', 'new market', 'এলিফ্যান্ট রোড',
            'elephant road', 'আজিমপুর', 'azimpur', 'নীলক্ষেত', 'nilkhet', 'কাটাবন', 'katabon', 'কলাবাগান',
            'kalabagan', 'সায়েন্স ল্যাব', 'science lab', 'লালবাগ', 'lalbagh', 'lalbag', 'চকবাজার',
            'chawkbazar', 'chawk bazar', 'বংশাল', 'bangshal', 'কোতোয়ালি', 'কোতোয়ালি', 'kotwali', 'সদরঘাট',
            'sadarghat', 'ইসলামপুর', 'islampur', 'শাঁখারীবাজার', 'shankhari bazar', 'ওয়ারী', 'ওয়ারী',
            'wari', 'টিকাটুলি', 'tikatuli', 'গেন্ডারিয়া', 'গেন্ডারিয়া', 'gendaria', 'সূত্রাপুর', 'sutrapur',
            'নারিন্দা', 'narinda', 'ধোলাইখাল', 'dholaikhal', 'নবাবপুর', 'nawabpur', 'আরমানিটোলা',
            'armanitola', 'বকশীবাজার', 'bakshibazar', 'কামরাঙ্গীরচর', 'কামরাঙ্গিরচর', 'kamrangirchar',
            'ইসলামবাগ', 'islambag', 'চাঁদনীঘাট', 'chandnighat', 'যাত্রাবাড়ী', 'যাত্রাবাড়ী', 'jatrabari',
            'jatra bari', 'ডেমরা', 'demra', 'শ্যামপুর', 'shyampur', 'কদমতলী', 'কদমতলি', 'kadamtali', 'মুগদা',
            'mugda', 'মান্ডা', 'manda', 'বাসাবো', 'basabo', 'গোরান', 'goran', 'নন্দীপাড়া', 'নন্দীপাড়া',
            'nandipara', 'মাদারটেক', 'madartek', 'খিলগাঁও তালতলা', 'khilgaon taltola', 'দনিয়া', 'দনিয়া',
            'donia', 'শনির আখড়া', 'শনির আখড়া', 'shanir akhra', 'রায়েরবাগ', 'rayerbag', 'মাতুয়াইল',
            'মাতুয়াইল', 'matuail', 'সারুলিয়া', 'sarulia', 'জুরাইন', 'jurain', 'পোস্তগোলা', 'postogola',
            'ধোলাইপাড়', 'dholaipar',
        ];
        foreach ($dhakaCity as $term) {
            if ($term !== '' && mb_strpos($normalized, $term) !== false) {
                return 'inside_dhaka';
            }
        }

        return 'outside_dhaka';
    }
}
