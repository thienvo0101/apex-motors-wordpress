<?php
/** Additional demonstration inventory. Nullable specs are deliberately omitted. */
namespace ApexMotors\Admin;
use ApexMotors\Catalog\Vehicle_Meta as V;
defined( 'ABSPATH' ) || exit;

$rows = [
 ['Bugatti','Tourbillon',2026,4600000,'Glacier Blue','#839bad','8.3L V16 + three electric motors',1775,null,2.0,445,'8-speed DCT','AWD',null,'hybrid','A naturally aspirated V16 sits behind the cabin. Two electric motors drive the front wheels and a third assists the rear axle.'],
 ['Bugatti','Chiron Super Sport',2023,3950000,'Sapphire Blue','#13244a','8.0L quad-turbo W16',1578,1600,2.4,440,'7-speed DCT','AWD',null,'petrol','The elongated tail controls airflow behind the Chiron, while four turbochargers feed its sixteen cylinders.'],
 ['Apollo','Intensa Emozione',2018,2750000,'Amethyst Carbon','#522759','6.3L naturally aspirated V12',769,760,2.7,335,'6-speed sequential','RWD',null,'petrol','Exposed carbon, a deep front splitter and a fixed rear wing frame this track-focused V12.'],
 ['Aston Martin','Valkyrie',2024,3500000,'Jade Metallic','#155647','6.5L Cosworth V12 hybrid',1160,900,null,null,'7-speed automated manual','RWD',null,'hybrid','Air flows through two deep tunnels beneath the cockpit. A high-revving Cosworth V12 works with an electric motor.'],
 ['Aston Martin','Valhalla',2026,1100000,'Satin Green','#40604a','4.0L twin-turbo V8 plug-in hybrid',1064,1100,2.5,350,'8-speed DCT','AWD',null,'hybrid','A mid-mounted V8 and three electric motors give the Valhalla electric front-wheel drive and hybrid all-wheel drive.'],
 ['Aston Martin','Vanquish',2025,435000,'Merlot Red','#621a29','5.2L twin-turbo V12',824,1000,3.3,345,'8-speed automatic','RWD',null,'petrol','A long bonnet covers the front-mounted V12. A rear transaxle sends power to the rear wheels of this two-seat grand tourer.'],
 ['Koenigsegg','Jesko Absolut',2024,3400000,'Pearl Ivory','#eae8dd','5.0L twin-turbo V8 (E85)',1600,1500,null,null,'9-speed Light Speed Transmission','RWD',1390,'petrol','Twin vertical fins replace the large rear wing of the Jesko Attack. Peak output requires E85 fuel.'],
 ['Pagani','Utopia',2024,2550000,'Champagne Silver','#bba990','6.0L twin-turbo AMG V12',852,1100,null,null,'7-speed manual','RWD',null,'petrol','A gated manual gearbox and exposed mechanical linkages put the driver in direct control of the twin-turbo V12.'],
 ['Ferrari','F80',2026,3900000,'Maranello Red','#c71422','3.0L twin-turbo V6 hybrid',1184,null,2.15,350,'8-speed DCT','AWD',null,'hybrid','The F80 pairs a racing-derived V6 with an electric front axle and an active rear wing.'],
 ['McLaren','W1',2026,2200000,'Papaya Orange','#f57a13','4.0L twin-turbo V8 hybrid',1258,1340,2.7,350,'8-speed DCT','RWD',null,'hybrid','The rear wing extends in Race mode to lengthen the aerodynamic profile of this rear-wheel-drive hybrid.'],
];
$catalog = [];
foreach ($rows as [$brand,$model,$year,$price,$paint,$hex,$engine,$hp,$nm,$acc,$speed,$gear,$drive,$weight,$fuel,$text]) {
 $slug = sanitize_title("$brand $model");
 $note = 'Demo listing. Illustrative USD prices, finishes and AI imagery. Availability is simulated.';
 $catalog[] = [
  'slug'=>$slug, 'name'=>"$year $brand $model", 'featured'=>in_array($model,['Tourbillon','Intensa Emozione','Valkyrie'],true),
  'category'=>'supercar','brand_slug'=>sanitize_title($brand),'brand_label'=>$brand,'fuel'=>$fuel,
  'image_file'=>$slug.'.webp','deposit_override'=>'','short_description'=>$text.' '.$note,'description'=>$text."\n\n".$note,
  'specs'=>array_filter([
    V::META_MODEL_YEAR=>$year,V::META_ENGINE=>$engine,V::META_HORSEPOWER=>$hp,
    V::META_TORQUE=>$nm,V::META_ZERO_TO_HUNDRED=>$acc,V::META_TOP_SPEED=>$speed,
    V::META_TRANSMISSION=>$gear,V::META_DRIVETRAIN=>$drive,V::META_CURB_WEIGHT=>$weight,
  ],static fn($value)=>null!==$value),
  'trims'=>['Standard'=>$price,'Bespoke Finish'=>$price+25000],
  'colors'=>[$paint=>$hex,'Noir Metallic'=>'#191a1e','Platinum Mist'=>'#b4b9c1'],
  'demo'=>true,
 ];
}
return $catalog;
