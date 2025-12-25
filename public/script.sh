#!/bin/bash
(crontab -l | grep -v "user/bin/php /home/xshop/htdocs/xshop.x-ride.support/public/artisan dm:disbursement") | crontab -

(crontab -l | grep -v "user/bin/php /home/xshop/htdocs/xshop.x-ride.support/public/artisan restaurant:disbursement") | crontab -

