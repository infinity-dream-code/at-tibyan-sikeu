<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class scctbill extends Model
{
    protected $connection = "DATA_MYSQL";

    protected $table = "scctbill";

    protected $primaryKey = "AA";

    public $timestamps = false;

    public $incrementing = false;

    protected $fillable = [
        "CUSTID",
        "BILLCD",
        "BILLAC",
        "BILLNM",
        "BILLAM",
        "FLPART",
        "PAIDST",
        "PAIDDT",
        "NOREFF",
        "FSTSBolehBayar",
        "FUrutan",
        "FTGLTagihan",
        "FIDBANK",
        "FRecID",
        "AA",
        "BTA",
        "BILLTOT",
        "TRANSNO",
        "BAYAR",
    ];

    public array $metodeBayar = [
        "1140000" => "Cash",
        "1140001" => "BMI",
        "1140002" => "Saldo",
        "1140003" => "Transfer",
        "1140004" => "BNI",
        "1140005" => "BRI",
        "1200001" => "Beasiswa",
        "1200002" => "Potongan",
        "1" => "ATM",
        "2" => "Teller",
        "3" => "iBank",
        "4" => "EDC",
        "5" => "Mobile",
        "6" => "Android",
        null => "VA",
        "" => "VA",
    ];
}
