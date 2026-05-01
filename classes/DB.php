<?php
class DB {
    public static function connect(): mysqli {
        return new mysqli("localhost", "root", "", "easy_ev_charging");
    }
}

