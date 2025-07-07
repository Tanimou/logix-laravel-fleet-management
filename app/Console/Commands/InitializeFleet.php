<?php


namespace App\Console\Commands;
use Illuminate\Console\Command;

class InitializeFleet extends Command
{
    protected $signature = 'fleet:initialize';
    protected $description = 'Initialize the fleet by running all necessary commands';

    public function handle()
    {
        $this->call('fleet:check-expired-contracts');
        $this->call('notify:expired-policies');
        $this->call('notify:maintenance');
        $this->call('sync:fleeti-gps');
        $this->call('sync:okontrol-gps');
        $this->call('sync:optimum-gps');
        $this->call('notify:speed-limit');
        $this->call('sync:yango-trips');
        $this->call('notify:vehicle-without-driver');
        $this->call('notify:vehicle-without-gps-data');
        $this->call('sync:tracksafe-gps');
    }
}