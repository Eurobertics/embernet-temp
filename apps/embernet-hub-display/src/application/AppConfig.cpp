#include "application/AppConfig.hpp"

#include <cstdlib>
#include <stdexcept>
#include <string_view>

namespace {

std::string requiredEnvironment(const char* name)
{
    const auto* value = std::getenv(name);
    if (value == nullptr || std::string_view{value}.empty()) {
        throw std::runtime_error{std::string{"Required environment variable is missing: "} + name};
    }

    return value;
}

std::string optionalEnvironment(const char* name, const char* fallback = "")
{
    const auto* value = std::getenv(name);
    return value == nullptr ? fallback : value;
}

} // namespace

namespace embernet::application {

AppConfig AppConfig::fromEnvironment()
{
    return {
        .coreApiUrl = requiredEnvironment("EMBERNET_CORE_API_URL"),
        .apiToken = requiredEnvironment("EMBERNET_API_TOKEN"),
        .sensorIdentifier = requiredEnvironment("EMBERNET_SENSOR_IDENTIFIER"),
        .displayDevice = optionalEnvironment("EMBERNET_DISPLAY_DEVICE", "/dev/fb0"),
        .inputDevice = optionalEnvironment("EMBERNET_INPUT_DEVICE"),
        .pollInterval = std::chrono::seconds{120},
    };
}

} // namespace embernet::application
