#include "application/EmberNetApi.hpp"

#include <nlohmann/json.hpp>

#include <algorithm>
#include <chrono>
#include <cctype>
#include <iomanip>
#include <sstream>
#include <stdexcept>
#include <string_view>

namespace {

using Json = nlohmann::json;

std::string urlEncode(const std::string_view input)
{
    std::ostringstream encoded;
    encoded << std::hex << std::uppercase;

    for (const auto character : input) {
        const auto byte = static_cast<unsigned char>(character);
        if (std::isalnum(byte) != 0 || character == '-' || character == '_' || character == '.') {
            encoded << character;
        } else {
            encoded << '%' << std::setw(2) << std::setfill('0') << static_cast<int>(byte);
        }
    }

    return encoded.str();
}

Json parseResponse(const embernet::http::HttpResponse& response, const std::string_view endpoint)
{
    if (!response.transportSucceeded()) {
        throw std::runtime_error{std::string{endpoint} + ": " + response.error};
    }
    if (!response.isSuccessful()) {
        throw std::runtime_error{
            std::string{endpoint} + " returned HTTP " + std::to_string(response.statusCode)
        };
    }

    auto payload = Json::parse(response.body);
    if (payload.value("status", "") != "ok" || !payload.contains("data")) {
        throw std::runtime_error{std::string{endpoint} + " returned an invalid payload"};
    }

    return payload.at("data");
}

std::chrono::system_clock::time_point parseTimestamp(const std::string& value)
{
    std::tm parsed{};
    std::istringstream input{value};
    input >> std::get_time(&parsed, "%Y-%m-%dT%H:%M:%S");
    if (input.fail()) {
        throw std::runtime_error{"Invalid sensor timestamp: " + value};
    }

    return std::chrono::system_clock::from_time_t(timegm(&parsed));
}

double parseTemperature(const Json& value)
{
    if (value.is_number()) {
        return value.get<double>();
    }
    if (value.is_string()) {
        return std::stod(value.get<std::string>());
    }

    throw std::runtime_error{"Temperature is neither a number nor a numeric string"};
}

std::vector<std::string> parseTextArray(const Json& value)
{
    const auto parsed = value.is_string() ? Json::parse(value.get<std::string>()) : value;
    if (!parsed.is_array()) {
        throw std::runtime_error{"Expected a JSON array"};
    }

    std::vector<std::string> result;
    for (const auto& item : parsed) {
        if (item.is_string()) {
            result.push_back(item.get<std::string>());
        } else {
            result.push_back(item.dump());
        }
    }
    return result;
}

} // namespace

namespace embernet::application {

EmberNetApi::EmberNetApi(
    std::string baseUrl,
    std::string apiToken,
    std::string sensorIdentifier
)
    : client_{
        std::move(baseUrl),
        {
            {"Accept", "application/json"},
            {"Authorization", "Bearer " + std::move(apiToken)},
        }
    }
    , sensorIdentifier_{std::move(sensorIdentifier)}
{
}

DashboardSnapshot EmberNetApi::fetchDashboard() const
{
    DashboardSnapshot snapshot;
    const auto sensor = urlEncode(sensorIdentifier_);

    const auto rawResponse = client_.get(
        "/api/v1/getrawdata?sensor_identifier=" + sensor +
        "&limit=" + std::to_string(temperaturePointLimit)
    );
    for (const auto& item : parseResponse(rawResponse, "getrawdata")) {
        const auto raw = Json::parse(item.at("data").get<std::string>());
        snapshot.temperatures.push_back({
            .measuredAt = parseTimestamp(raw.at("created_at").get<std::string>()),
            .valueCelsius = parseTemperature(raw.at("tempsensor")),
        });
    }
    std::ranges::sort(
        snapshot.temperatures,
        {},
        &TemperaturePoint::measuredAt
    );

    const auto analysisResponse = client_.get(
        "/api/v1/analysis-history?sensor_identifier=" + sensor + "&limit=2"
    );
    for (const auto& item : parseResponse(analysisResponse, "analysis-history")) {
        snapshot.analyses.push_back({
            .status = item.value("status", "unknown"),
            .summary = item.value("summary", ""),
            .anomalies = parseTextArray(item.value("anomalies", "[]")),
            .periodFrom = item.value("analysis_period_from", ""),
            .periodTo = item.value("analysis_period_to", ""),
            .model = item.value("model_used", ""),
        });
    }

    snapshot.fetchedAt = std::chrono::system_clock::now();
    return snapshot;
}

} // namespace embernet::application
