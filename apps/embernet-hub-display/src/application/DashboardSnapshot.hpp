#pragma once

#include <chrono>
#include <string>
#include <vector>

namespace embernet::application {

inline constexpr std::size_t temperaturePointLimit = 400;

struct TemperaturePoint {
    std::chrono::system_clock::time_point measuredAt;
    double valueCelsius;
};

struct Analysis {
    std::string status;
    std::string summary;
    std::vector<std::string> anomalies;
    std::string periodFrom;
    std::string periodTo;
    std::string model;
};

struct DashboardSnapshot {
    std::vector<TemperaturePoint> temperatures;
    std::vector<Analysis> analyses;
    std::chrono::system_clock::time_point fetchedAt;
    std::string error;
};

} // namespace embernet::application
