#include "application/AppConfig.hpp"
#include "application/DataWorker.hpp"
#include "application/EmberNetApi.hpp"
#include "ui/Dashboard.hpp"

#ifdef EMBERNET_LINUX_BACKEND
#include "platform/LinuxBackend.hpp"
#else
#include "platform/SdlBackend.hpp"
#endif

#include <lvgl.h>

#include <chrono>
#include <cstdlib>
#include <ctime>
#include <exception>
#include <iostream>
#include <thread>

int main()
{
    try {
        setenv("TZ", "Europe/Berlin", 0);
        tzset();
        lv_init();

        const auto config = embernet::application::AppConfig::fromEnvironment();
        {
#ifdef EMBERNET_LINUX_BACKEND
            embernet::platform::LinuxBackend backend{
                config.displayDevice,
                config.inputDevice,
            };
#else
            embernet::platform::SdlBackend backend{800, 480};
#endif
            embernet::application::DataWorker dataWorker{
                embernet::application::EmberNetApi{
                    config.coreApiUrl,
                    config.apiToken,
                    config.sensorIdentifier,
                },
                config.pollInterval,
            };
            embernet::ui::Dashboard dashboard{dataWorker};

            while (backend.isRunning()) {
                const auto wait = lv_timer_handler();
                std::this_thread::sleep_for(
                    std::chrono::milliseconds{wait == LV_NO_TIMER_READY ? 5U : wait}
                );
            }
        }

        lv_deinit();
        return 0;
    } catch (const std::exception& error) {
        std::cerr << "embernet-hub-display: " << error.what() << '\n';
        return 1;
    }
}
