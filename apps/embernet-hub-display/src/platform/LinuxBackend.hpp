#pragma once

#include <string>

struct _lv_display_t;
struct _lv_indev_t;

namespace embernet::platform {

class LinuxBackend final {
public:
    LinuxBackend(const std::string& displayDevice, const std::string& inputDevice);

    [[nodiscard]] bool isRunning() const;

private:
    _lv_display_t* display_;
    _lv_indev_t* touch_;
};

} // namespace embernet::platform
