#pragma once

#include <chrono>
#include <string>

namespace embernet::application {

struct AppConfig {
    std::string coreApiUrl;
    std::string apiToken;
    std::string sensorIdentifier;
    std::string displayDevice;
    std::string inputDevice;
    std::chrono::seconds pollInterval{120};

    [[nodiscard]] static AppConfig fromEnvironment();
};

} // namespace embernet::application
