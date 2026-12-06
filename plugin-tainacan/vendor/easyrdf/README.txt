EasyRdf 1.1.1 (https://github.com/easyrdf/easyrdf), BSD 3-Clause License.
Copied from the lib/ folder of the official release. The only change is the
#[\ReturnTypeWillChange] attribute on the ArrayAccess, Countable and
SeekableIterator methods of Resource, Collection and Container, which removes
the deprecation notices on PHP 8.1 and newer (on older PHP it is a comment).
