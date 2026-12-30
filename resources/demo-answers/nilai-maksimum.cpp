#include <iostream>

int main() {
    int n, value, maximum;
    std::cin >> n >> maximum;
    for (int i = 1; i < n; ++i) {
        std::cin >> value;
        if (value > maximum) maximum = value;
    }
    std::cout << maximum << '\n';
}
