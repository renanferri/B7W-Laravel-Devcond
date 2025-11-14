<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\AreaDisabledDay;
use App\Models\Reservation;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReservationController extends Controller
{
    private $loggedUser;

    public function __construct()
    {
        $this->loggedUser = auth()->user();
    }

    public function getReservations()
    {
        $array = ['error' => '', 'list' => []];

        $daysHelper = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];

        $areas = Area::where('allowed', 1)->get();

        foreach ($areas as $area) {
            
            $dayList = explode(',', $area['days']);

            $dayGroups = [];

            // Add primeiro dia
            $currentDay = intval(current($dayList));
            $dayGroups[] = $daysHelper[$currentDay];
            array_shift($dayList);

            // Add dias relevantes
            foreach ($dayList as $day) {
                
                if (intval($day) != ($currentDay + 1)) {
                    $dayGroups[] = $daysHelper[$currentDay];
                    $dayGroups[] = $daysHelper[$day];
                }

                $currentDay = intval($day);
            }

            // Add ultimo dia            
            $dayGroups[] = $daysHelper[end($dayList)];

            // Juntando as datas (Dia 1 - Dia 2)
            $dates = '';
            $close = 0;
            foreach ($dayGroups as $group) {
                
                if ($close === 0) {
                    $dates .= $group;
                } else {
                    $dates .= '-' . $group . ',';
                }

                $close = 1 - $close;
            }

            $dates = explode(',', $dates);
            array_pop($dates);

            // Adicionando o TIME
            $start = date('H:i', strtotime($area['start_time']));
            $end = date('H:i', strtotime($area['end_time']));

            foreach ($dates as $dKey => $dValue) {
                $dayAloneArr = explode('-', $dates[$dKey]);
                
                if ($dayAloneArr[0] == $dayAloneArr[1])  // Ex: Qua-Qua
                    $dates[$dKey] = $dayAloneArr[0];

                $dates[$dKey] .= ' ' . $start . ' às ' . $end;
            }
            
            $array['list'][] = [
                'id' => $area['id'],
                'cover' => asset('storage/' . $area['cover']),
                'title' => $area['title'],
                'dates' => $dates
            ];
        }

        return $array;
    }

    public function getDisabledDates($id)
    {
        $array = ['error' => '', 'list' => []];

        $area = Area::find($id);

        if (!$area) {
            $array['error'] = 'Área inexistente';
            return $array;
        }

        // Dias disabled padrão
        $disabledDays = AreaDisabledDay::where('id_area', $id)->get();

        foreach ($disabledDays as $disabledDay) {
            $array['list'][] = $disabledDay['day'];   
        }

        // Dias disabled através do allowed
        $allowedDays = explode(',', $area['days']);
        $offDays = [];
        
        for ($i=0; $i < 6; $i++) { 
            if (!in_array($i, $allowedDays)) {
                $offDays[] = $i;
            }
        }

        // Listar os dias proibidos +3 meses pra frente
        $start = time();
        $end = strtotime('+3 months');
        $current = $start;

        // while(true) {
        //     if ($current < $end) {

        //         $wd = date('w', $current);
                
        //         if (in_array($wd, $offDays)) {
        //             $array['list'][] = date('Y-m-d', $current);   
        //         }

        //         $current = strtotime('+1 day', $current);
        //     } else {
        //         break;
        //     }
        // }
        
        for ($i = $start; $current < $end; $current = strtotime('+1 day', $current)) { 
            $wd = date('w', $current);
                
            if (in_array($wd, $offDays)) {
                $array['list'][] = date('Y-m-d', $current);   
            }
        }

        return $array;
    }

    public function getTimes($id, Request $request)
    {
        $array = ['error' => '', 'list' => []];

        $area = Area::find($id);

        if (!$area) {
            $array['error'] = 'Área inexistente';
            return $array;
        }

        $validator = Validator::make($request->all(), [
            'date' => 'required|date_format:Y-m-d'
        ]);

        if ($validator->fails()) {
            $array['error'] = $validator->errors()->first();
            return $array;
        }

        $date = $request->input('date');
        
        // 1 - Verificar se é dia disabled
        $existingDisabledDay = AreaDisabledDay::where('id_area', $id)
            ->where('day', $date)
            ->count();

        if ($existingDisabledDay > 0) {
            $array['error'] = 'Data não permitida';
            return $array;
        }    

        // 2 - Verificar se é dia permitido         
        $weekday = date('w', strtotime($date));
        $allowedDays = explode(',', $area['days']);
        
        if(!in_array($weekday, $allowedDays)) {
            $array['error'] = 'Dia semana não permitido';
            return $array;
        }

        // 3 - Horas reservadas
        $reservations = Reservation::where('id_area', $id)
        ->whereBetween('reservation_date', [
            $date. ' 00:00:00',
            $date. ' 23:59:59'
        ])
        ->get();

        $toRemove = [];
        foreach ($reservations as $reservation) {
            $time = date('H:i:s', strtotime($reservation['reservation_date']));
            $toRemove[] = $time;
        }

        // 4 - Recupera todos os horários possíveis permitidos
        $start = strtotime($area['start_time']);
        $end = strtotime($area['end_time']);
        $times = [];

        for (
            $lastTime = $start; 
            $lastTime < $end; 
            $lastTime = strtotime('+1 hour', $lastTime)
        ) { 
            $times[] = $lastTime;   
        }

        $timeList = [];

        foreach ($times as $time) {
            $idTime = date('H:i:s', $time);
            if (!in_array($idTime, $toRemove)) {            
                $timeList[] = [
                    'id' => $idTime,
                    'title' => date('H:i', $time) . ' - ' . date('H:i', strtotime('+1 hour', $time))
                ];
            }
        }

        $array['list'] = $timeList;

        return $array;
    }

    public function setReservation($id, Request $request)
    {
        $array = ['error' => '']; 

        $validator = Validator::make($request->all(), [
            'property' => 'required',
            'date' => 'required|date_format:Y-m-d',
            'time' => 'required|date_format:H:i:s'            
        ]);

        if ($validator->fails()) {
            $array['error'] = $validator->errors()->first();
            return $array;
        }

        $date = $request->input('date');
        $time = $request->input('time');
        $property = $request->input('property');

        if (substr($time, -5) != "00:00") {
            $array['error'] = 'Hora deve ser cheia';
            return $array;
        }

        $unit = Unit::find($property);
        $area = Area::find($id);

        if (!$unit || !$area) {
            $array['error'] = 'Dados incorretos';
            return $array;
        }

        $weekday = date('w', strtotime($date));
        // 1 - Verificar se está dentro da Disponibildade Padrão
        
        // 1.1 Verfica o dia
        $allowedDays = explode(',', $area['days']);
        if(!in_array($weekday, $allowedDays)) {
            $array['error'] = 'Reserva não permitida neste dia/horário';
            return $array;
        }

        $start = strtotime($area['start_time']);
        $end = strtotime('-1 hour',strtotime($area['end_time']));
        $revtime = strtotime($time);
        
        // 1.2 Verfica a hora
        if ($revtime < $start || $revtime > $end) {
            $array['error'] = 'Reserva não permitida neste dia/horário';
            return $array;
        }

        // 2 - Verificar se está fora dos DisabledDays
        $existingDisabledDay = AreaDisabledDay::where('id_area', $id)
            ->where('day', $date)
            ->count();

        if ($existingDisabledDay > 0) {
            $array['error'] = 'Reserva não permitida neste dia/horário';
            return $array;
        }    

        // 3 - Verficar se não existe outra reserva no mesmo dia/hora
        $existingReservations = Reservation::where('id_area', $id)
            ->where('reservation_date', $date . ' ' . $time)
            ->count();

        if ($existingReservations > 0) {
            $array['error'] = 'Reserva não permitida neste dia/horário';
            return $array;
        }
        
        $newRerservation = new Reservation();
        $newRerservation->id_unit = $property;
        $newRerservation->id_area = $id;
        $newRerservation->reservation_date = $date . ' ' .$time;
        $newRerservation->save();

        return $array;
    }

    public function getMyReservations(Request $request)
    {
        $array = ['error' => '', 'list' => []];

        $property = $request->input('property');

        if (!$property) {
            $array['error'] = 'Propriedade necessária';
            return $array;
        }

        $unit = Unit::find($property);

        if (!$unit) {
            $array['error'] = 'Propriedade necessária';
            return $array;
        }

        $reservations = Reservation::where('id_unit', $property)
            ->orderBy('reservation_date', 'DESC')
            ->get();

        foreach ($reservations as $reservation) {
            $area = Area::find($reservation['id_area']);

            $daterev = date('d/m/Y H:i', strtotime($reservation['reservation_date']));
            $aftertime = date('H:i', strtotime('+1 hour', strtotime($reservation['reservation_date'])));
            $daterev .= ' à ' . $aftertime;

            $array['list'][] = [
                'id' => $reservation['id'],
                'id_area_' => $reservation['id_area'],
                'title' => $area['title'],
                'cover' => asset('storage/' . $area['cover']),
                'datereserved' => $daterev
            ];
        }

        return $array;
    }

    public function delMyReservations($id)
    {
        $array = ['error' => ''];

        $reservation = Reservation::find($id);

        if (!$reservation) {
            $array['error'] = 'Reserva inexistente';
            return $array;
        }

        $unit = Unit::where('id', $reservation['id_unit'])
            ->where('id_owner', $this->loggedUser->id)
            ->count();

        if ($unit == 0) {
            $array['error'] = 'Esta reserva não é sua!';
            return $array;
        }

        $reservation->delete();

        return $array;
    }
}
