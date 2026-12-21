<?php

namespace EmberNet\Hub\Scheduler;

use EmberNet\Hub\Message\CheckProactiveTasksMessage;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;

#[AsSchedule('proactive')]
class ProactiveScheduler implements ScheduleProviderInterface
{
    public function getSchedule(): Schedule
    {
        return (new Schedule())
            ->add(RecurringMessage::cron('* * * * *', new CheckProactiveTasksMessage()));
    }
}
